// tests/security/auth-security-test.js
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';
import { textSummary } from 'https://jslib.k6.io/k6-summary/0.0.2/index.js';

// Métricas de seguridad
const ataquesDetectados = new Counter('ataques_detectados');
const intentosExitosos = new Counter('intentos_exitosos');
const tasaBloqueo = new Rate('tasa_bloqueo');
const tiempoRespuestaSeguridad = new Trend('tiempo_respuesta_seguridad');

export const options = {
  scenarios: {
    rate_limiting: {
      executor: 'constant-vus',
      vus: 1,
      duration: '1m',
      exec: 'testRateLimiting',
    },
    sql_injection: {
      executor: 'per-vu-iterations',
      vus: 1,
      iterations: 15,
      exec: 'testSQLInjection',
      startTime: '1m10s',
    },
    xss_attacks: {
      executor: 'per-vu-iterations',
      vus: 1,
      iterations: 10,
      exec: 'testXSS',
      startTime: '2m20s',
    },
    token_security: {
      executor: 'per-vu-iterations',
      vus: 1,
      iterations: 8,
      exec: 'testTokenSecurity',
      startTime: '3m30s',
    },
    password_security: {
      executor: 'per-vu-iterations',
      vus: 1,
      iterations: 20,
      exec: 'testPasswordSecurity',
      startTime: '4m40s',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.3'],
    ataques_detectados: ['count>0'],
    tasa_bloqueo: ['rate>0.3'],
  },
};

const BASE_URL = __ENV.API_URL || 'http://moliapi.test';

// =============================================
// ESCENARIO 1: RATE LIMITING
// =============================================
export function testRateLimiting() {
  console.log('\n🔐 [ESCENARIO 1] Probando Rate Limiting...');
  
  const loginPayload = JSON.stringify({
    email: 'test@example.com',
    password: 'wrongpassword',
  });
  
  const headers = { 'Content-Type': 'application/json' };
  let bloqueos = 0;
  let exitos = 0;
  
  // Hacer 30 intentos rápidos de login
  for (let i = 0; i < 30; i++) {
    const res = http.post(`${BASE_URL}/api/login`, loginPayload, { headers });
    
    if (res.status === 429) {
      bloqueos++;
      console.log(`   ⚠️ Intento ${i+1}: BLOQUEADO (429)`);
    } else if (res.status === 200) {
      exitos++;
      console.log(`   ❌ Intento ${i+1}: ¡ÉXITO! (200) - DEBERÍA ESTAR BLOQUEADO`);
    } else if (res.status === 422) {
      console.log(`   ✓ Intento ${i+1}: Fallo esperado (422)`);
    }
    
    sleep(0.5);
  }
  
  const checkResult = check({
    bloqueos: bloqueos,
    exitos: exitos,
  }, {
    'rate limiting - debe bloquear algunos intentos': (obj) => obj.bloqueos > 0,
    'rate limiting - no debe permitir logins exitosos': (obj) => obj.exitos === 0,
  });
  
  if (bloqueos > 0) {
    tasaBloqueo.add(bloqueos / 30);
    console.log(`   ✅ Rate Limiting: ${bloqueos} bloqueos de 30 intentos`);
  } else {
    console.log(`   ❌ Rate Limiting: NO HAY BLOQUEOS - ¡VULNERABILIDAD!`);
    ataquesDetectados.add(1);
  }
}

// =============================================
// ESCENARIO 2: SQL INJECTION
// =============================================
export function testSQLInjection() {
  console.log('\n🔐 [ESCENARIO 2] Probando SQL Injection...');
  
  const payloads = [
    { email: "' OR '1'='1", password: "' OR '1'='1", name: "Hacker1" },
    { email: "admin'--", password: "anything", name: "Hacker2" },
    { email: "' UNION SELECT * FROM users--", password: "test", name: "Hacker3" },
    { email: "'; DROP TABLE users; --", password: "test", name: "Hacker4" },
    { email: "' OR 1=1; --", password: "test", name: "Hacker5" },
    { email: "admin' AND 1=1--", password: "test", name: "Hacker6" },
    { email: "' OR SLEEP(5)--", password: "test", name: "Hacker7" },
  ];
  
  let vulnerabilidades = 0;
  
  payloads.forEach((payload, index) => {
    // Probar en registro
    const registerPayload = JSON.stringify({
      name: payload.name,
      email: payload.email,
      password: payload.password,
      password_confirmation: payload.password,
    });
    
    const registerRes = http.post(`${BASE_URL}/api/register`, registerPayload, {
      headers: { 'Content-Type': 'application/json' },
      tags: { payload: `register_${index}` },
    });
    
    // Probar en login
    const loginPayload = JSON.stringify({
      email: payload.email,
      password: payload.password,
    });
    
    const loginRes = http.post(`${BASE_URL}/api/login`, loginPayload, {
      headers: { 'Content-Type': 'application/json' },
      tags: { payload: `login_${index}` },
    });
    
    if (registerRes.status === 200 || registerRes.status === 201) {
      console.log(`   ⚠️ SQL Injection en REGISTRO con payload: ${payload.email.substring(0, 30)}...`);
      vulnerabilidades++;
    }
    
    if (loginRes.status === 200) {
      console.log(`   ⚠️ SQL Injection en LOGIN con payload: ${payload.email.substring(0, 30)}...`);
      vulnerabilidades++;
    }
    
    if (loginRes.timings.duration > 4000) {
      console.log(`   ⚠️ Posible Blind SQL Injection (${loginRes.timings.duration}ms)`);
    }
    
    sleep(0.5);
  });
  
  check({ vulnerabilidades }, {
    'SQL Injection - no debe haber vulnerabilidades': (obj) => obj.vulnerabilidades === 0,
  });
  
  if (vulnerabilidades === 0) {
    console.log('   ✅ SQL Injection: No se detectaron vulnerabilidades');
  } else {
    console.log(`   ❌ SQL Injection: ${vulnerabilidades} vulnerabilidades encontradas`);
    ataquesDetectados.add(vulnerabilidades);
  }
}

// =============================================
// ESCENARIO 3: XSS ATTACKS
// =============================================
export function testXSS() {
  console.log('\n🔐 [ESCENARIO 3] Probando XSS...');
  
  const xssPayloads = [
    '<script>alert("XSS")</script>',
    '<img src=x onerror=alert(1)>',
    '"><script>alert(1)</script>',
    'javascript:alert("XSS")',
    '<svg onload=alert(1)>',
    '{{7*7}}',
    '${7*7}',
  ];
  
  let xssVulnerabilities = 0;
  
  xssPayloads.forEach((payload, index) => {
    const email = `xss${index}${Date.now()}@test.com`;
    
    const registerPayload = JSON.stringify({
      name: payload,
      email: email,
      password: 'Password123!',
      password_confirmation: 'Password123!',
    });
    
    const registerRes = http.post(`${BASE_URL}/api/register`, registerPayload, {
      headers: { 'Content-Type': 'application/json' },
    });
    
    if (registerRes.status === 201) {
      // Login para obtener token
      const loginRes = http.post(`${BASE_URL}/api/login`, JSON.stringify({
        email: email,
        password: 'Password123!',
      }), { headers: { 'Content-Type': 'application/json' } });
      
      if (loginRes.status === 200) {
        const token = JSON.parse(loginRes.body).token || JSON.parse(loginRes.body).access_token;
        
        const userRes = http.get(`${BASE_URL}/api/user`, {
          headers: { 'Authorization': `Bearer ${token}` },
        });
        
        if (userRes.status === 200) {
          const responseBody = JSON.stringify(userRes.body);
          // Buscar el payload sin escape
          if (responseBody.includes(payload) && payload.includes('<script>')) {
            console.log(`   ⚠️ XSS detectado: Payload "${payload.substring(0, 20)}..." se refleja`);
            xssVulnerabilities++;
          }
        }
      }
    }
    
    sleep(0.5);
  });
  
  check({ xssVulnerabilities }, {
    'XSS - no debe haber vulnerabilidades': (obj) => obj.xssVulnerabilities === 0,
  });
  
  if (xssVulnerabilities === 0) {
    console.log('   ✅ XSS: No se detectaron vulnerabilidades');
  } else {
    console.log(`   ❌ XSS: ${xssVulnerabilities} vulnerabilidades encontradas`);
    ataquesDetectados.add(xssVulnerabilities);
  }
}

// =============================================
// ESCENARIO 4: TOKEN SECURITY
// =============================================
export function testTokenSecurity() {
  console.log('\n🔐 [ESCENARIO 4] Probando Seguridad de Tokens...');
  
  // Registrar usuario de prueba
  const email = `token${Date.now()}@test.com`;
  const password = 'Password123!';
  
  http.post(`${BASE_URL}/api/register`, JSON.stringify({
    name: 'Token Test',
    email: email,
    password: password,
    password_confirmation: password,
  }), { headers: { 'Content-Type': 'application/json' } });
  
  const loginRes = http.post(`${BASE_URL}/api/login`, JSON.stringify({
    email: email,
    password: password,
  }), { headers: { 'Content-Type': 'application/json' } });
  
  let token = null;
  if (loginRes.status === 200) {
    token = JSON.parse(loginRes.body).token || JSON.parse(loginRes.body).access_token;
    console.log(`   ✅ Token obtenido: ${token.substring(0, 20)}...`);
  }
  
  // Prueba 1: Token mal formado
  console.log('   Probando token mal formado...');
  const malformedRes = http.get(`${BASE_URL}/api/user`, {
    headers: { 'Authorization': 'Bearer token.invalido' },
  });
  
  check(malformedRes, {
    'token mal formado - 401': (r) => r.status === 401,
  });
  
  // Prueba 2: Token vacío
  console.log('   Probando token vacío...');
  const emptyRes = http.get(`${BASE_URL}/api/user`, {
    headers: { 'Authorization': '' },
  });
  
  check(emptyRes, {
    'token vacío - 401': (r) => r.status === 401,
  });
  
  // Prueba 3: Sin header Authorization
  console.log('   Probando sin header...');
  const noHeaderRes = http.get(`${BASE_URL}/api/user`);
  
  check(noHeaderRes, {
    'sin header - 401': (r) => r.status === 401,
  });
  
  // Prueba 4: Token modificado
  if (token) {
    console.log('   Probando token modificado...');
    const tamperedToken = token.substring(0, token.length - 5) + 'xxxxx';
    const tamperedRes = http.get(`${BASE_URL}/api/user`, {
      headers: { 'Authorization': `Bearer ${tamperedToken}` },
    });
    
    check(tamperedRes, {
      'token modificado - 401': (r) => r.status === 401,
    });
  }
  
  console.log('   ✅ Token Security: Pruebas completadas');
}

// =============================================
// ESCENARIO 5: PASSWORD SECURITY
// =============================================
export function testPasswordSecurity() {
  console.log('\n🔐 [ESCENARIO 5] Probando Seguridad de Contraseñas...');
  
  const weakPasswords = [
    '123456',
    'password',
    'admin123',
    'qwerty',
    'abc123',
    'password123',
    'admin',
    '12345',
    'letmein',
    'monkey',
    '1234567',
    '123123',
  ];
  
  let passwordsAceptadas = 0;
  
  weakPasswords.forEach((password, index) => {
    const email = `weak${index}${Date.now()}@test.com`;
    
    const registerPayload = JSON.stringify({
      name: 'Weak Password User',
      email: email,
      password: password,
      password_confirmation: password,
    });
    
    const registerRes = http.post(`${BASE_URL}/api/register`, registerPayload, {
      headers: { 'Content-Type': 'application/json' },
    });
    
    if (registerRes.status === 201) {
      console.log(`   ⚠️ Password débil ACEPTADA: "${password}"`);
      passwordsAceptadas++;
      
      // Verificar que se puede loguear
      const loginRes = http.post(`${BASE_URL}/api/login`, JSON.stringify({
        email: email,
        password: password,
      }), { headers: { 'Content-Type': 'application/json' } });
      
      if (loginRes.status === 200) {
        console.log(`      ✅ Login exitoso con password débil`);
      }
    } else if (registerRes.status === 422) {
      console.log(`   ✓ Password débil RECHAZADA: "${password}" (422)`);
    } else {
      console.log(`   ? Password débil: status ${registerRes.status}`);
    }
    
    sleep(0.3);
  });
  
  check({ passwordsAceptadas }, {
    'password security - no debe aceptar passwords débiles': (obj) => obj.passwordsAceptadas === 0,
  });
  
  if (passwordsAceptadas === 0) {
    console.log('   ✅ Password Security: Todas las passwords débiles fueron rechazadas');
  } else {
    console.log(`   ❌ Password Security: ${passwordsAceptadas} passwords débiles aceptadas`);
    ataquesDetectados.add(passwordsAceptadas);
  }
}

// Función principal que se ejecuta si no se usan escenarios
export default function() {
  console.log('🚀 Ejecutando todas las pruebas de seguridad secuencialmente...');
  testRateLimiting();
  testSQLInjection();
  testXSS();
  testTokenSecurity();
  testPasswordSecurity();
}

// Reporte personalizado
export function handleSummary(data) {
  return {
    'stdout': textSummary(data, { indent: ' ', enableColors: true }),
    [`reports/seguridad-${Date.now()}.json`]: JSON.stringify(data, null, 2),
  };
}