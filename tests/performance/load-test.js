// tests/performance/load-test.js
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Trend, Rate } from 'k6/metrics';
import { textSummary } from 'https://jslib.k6.io/k6-summary/0.0.2/index.js';

// Métricas personalizadas
const registroExitosos = new Counter('registros_exitosos');
const loginExitosos = new Counter('logins_exitosos');
const tiempoRespuestaLento = new Trend('tiempo_respuesta_lento');
const tasaErrorReal = new Rate('tasa_error_real');
const rateLimitAlcanzado = new Counter('rate_limit_alcanzado');
const validaciones = new Counter('validaciones');
const erroresServidor = new Counter('errores_servidor'); // Nueva métrica

export const options = {
  scenarios: {
    carga_progresiva: {
      executor: 'ramping-vus',
      startVUs: __ENV.START_VUS ? parseInt(__ENV.START_VUS) : 1,
      stages: [
        { duration: '30s', target: __ENV.PEAK_VUS ? parseInt(__ENV.PEAK_VUS) : 10 },
        { duration: '1m', target: __ENV.PEAK_VUS ? parseInt(__ENV.PEAK_VUS) : 10 },
        { duration: '30s', target: 0 },
      ],
      gracefulRampDown: '30s',
    },
  },
  
  thresholds: {
    http_req_duration: ['p(95)<500', 'p(99)<1000'],
    'registros_exitosos': ['count>0'],
    'logins_exitosos': ['count>0'],
    'tasa_error_real': ['rate<0.01'], // Máx 1% de errores reales
    'rate_limit_alcanzado': ['count<500'],
    'errores_servidor': ['count<10'], // Máx 10 errores 500
  },
};

const BASE_URL = __ENV.API_URL || 'http://localhost:8000';

function generarUsuarioUnico() {
  const timestamp = Date.now() + Math.random();
  const randomNum = Math.floor(Math.random() * 10000);
  return {
    name: `Test User ${randomNum}`,
    email: `test${timestamp}@example.com`,
    password: 'Password123!',
  };
}

const tokenStore = [];

export default function () {
  const usuario = generarUsuarioUnico();
  let token = null;
  let errorReal = false;
  
  console.log(`\n👤 VU ${__VU} - Iteración ${__ITER}`);
  
  // =============================================
  // 1. REGISTRO
  // =============================================
  const registerPayload = JSON.stringify({
    name: usuario.name,
    email: usuario.email,
    password: usuario.password,
    password_confirmation: usuario.password,
  });
  
  const registerRes = http.post(`${BASE_URL}/api/register`, registerPayload, {
    headers: { 'Content-Type': 'application/json' },
    tags: { endpoint: 'register' },
  });
  
  check(registerRes, {
    'registro - status 201': (r) => r.status === 201,
    'registro - respuesta rápida': (r) => r.timings.duration < 500,
    'registro - no rate limited': (r) => r.status !== 429,
  });
  
  if (registerRes.status === 201) {
    registroExitosos.add(1);
    console.log(`   ✅ Registro exitoso: ${usuario.email}`);
    
    try {
      const body = JSON.parse(registerRes.body);
      usuario.id = body.user?.id || body.id || body.data?.user?.id;
      // Guardar para posibles logins futuros
      tokenStore.push({ email: usuario.email, password: usuario.password });
    } catch (e) {}
  } else if (registerRes.status === 422) {
    validaciones.add(1);
    console.log(`   ⚠️ Registro validación: ${usuario.email} (422 - ya existe)`);
    // 422 NO es error real
  } else if (registerRes.status === 429) {
    console.log(`   ⚠️ Rate limit alcanzado (429)`);
    rateLimitAlcanzado.add(1);
    errorReal = true; // 429 SÍ es error real (demasiadas peticiones)
  } else if (registerRes.status >= 500) {
    console.log(`   ❌ Error servidor: ${registerRes.status}`);
    erroresServidor.add(1);
    errorReal = true; // 500+ SÍ son errores reales
  } else {
    console.log(`   ❌ Registro falló: ${registerRes.status}`);
    // 400, 404, etc. - considerar contexto
    if (registerRes.status === 404) {
      console.log(`      ⚠️ Endpoint no encontrado - posible error de configuración`);
      errorReal = true;
    }
  }
  
  tiempoRespuestaLento.add(registerRes.timings.duration);
  sleep(1);

  // =============================================
  // 2. LOGIN (intentar con usuario registrado si existe)
  // =============================================
  // 70% de probabilidad de usar un usuario del pool si hay disponibles
  const usarUsuarioExistente = tokenStore.length > 0 && Math.random() < 0.7;
  const loginEmail = usarUsuarioExistente 
    ? tokenStore[Math.floor(Math.random() * tokenStore.length)].email 
    : usuario.email;
  const loginPassword = usarUsuarioExistente 
    ? tokenStore.find(u => u.email === loginEmail).password 
    : usuario.password;
  
  const loginPayload = JSON.stringify({
    email: loginEmail,
    password: loginPassword,
  });
  
  const loginRes = http.post(`${BASE_URL}/api/login`, loginPayload, {
    headers: { 'Content-Type': 'application/json' },
    tags: { endpoint: 'login' },
  });
  
  check(loginRes, {
    'login - status 200': (r) => r.status === 200,
    'login - respuesta rápida': (r) => r.timings.duration < 500,
  });
  
  if (loginRes.status === 200) {
    loginExitosos.add(1);
    console.log(`   ✅ Login exitoso: ${loginEmail}`);
    
    try {
      const body = JSON.parse(loginRes.body);
      token = body.token || body.access_token || body.data?.token;
      if (token) {
        console.log(`   🔑 Token obtenido`);
      }
    } catch (e) {
      console.log(`   ⚠️ No se pudo parsear token`);
    }
  } else if (loginRes.status === 422) {
    validaciones.add(1);
    console.log(`   ⚠️ Login validación: ${loginEmail} (422 - credenciales inválidas)`);
    // 422 NO es error real (esperado para usuarios no registrados)
  } else if (loginRes.status >= 500) {
    console.log(`   ❌ Error servidor en login: ${loginRes.status}`);
    erroresServidor.add(1);
    errorReal = true;
  } else if (loginRes.status === 429) {
    console.log(`   ⚠️ Rate limit alcanzado en login`);
    rateLimitAlcanzado.add(1);
    errorReal = true;
  } else {
    console.log(`   ❌ Login falló: ${loginRes.status}`);
    if (loginRes.status === 404) {
      errorReal = true;
    }
  }
  
  tiempoRespuestaLento.add(loginRes.timings.duration);
  
  // =============================================
  // 3. RUTAS PROTEGIDAS (si hay token)
  // =============================================
  if (token) {
    const authHeaders = {
      headers: { 'Authorization': `Bearer ${token}` },
    };
    
    // GET /api/user
    const userRes = http.get(`${BASE_URL}/api/user`, { headers: authHeaders.headers });
    
    check(userRes, {
      'user - status 200': (r) => r.status === 200,
    });
    
    if (userRes.status === 200) {
      console.log(`   ✅ Datos de usuario obtenidos`);
    } else if (userRes.status >= 500) {
      erroresServidor.add(1);
      errorReal = true;
      console.log(`   ❌ Error servidor en /api/user`);
    } else if (userRes.status === 401) {
      console.log(`   ⚠️ Token inválido/expirado (401) - esperado en algunos casos`);
      // 401 no es error real (es parte del flujo de autenticación)
    }
    
    tiempoRespuestaLento.add(userRes.timings.duration);
    sleep(0.5);
    
    // POST /api/logout
    const logoutRes = http.post(`${BASE_URL}/api/logout`, null, { headers: authHeaders.headers });
    
    check(logoutRes, {
      'logout - status 200': (r) => r.status === 200,
    });
    
    if (logoutRes.status === 200) {
      console.log(`   🚪 Logout exitoso`);
    } else if (logoutRes.status >= 500) {
      erroresServidor.add(1);
      errorReal = true;
    }
    
    tiempoRespuestaLento.add(logoutRes.timings.duration);
  } else {
    // Probar endpoint protegido sin token (debe dar 401)
    const userNoAuth = http.get(`${BASE_URL}/api/user`);
    check(userNoAuth, {
      'user sin token - status 401': (r) => r.status === 401,
    });
    // 401 es esperado, NO es error real
  }
  
  // =============================================
  // 4. REGISTRAR TASA DE ERROR REAL
  // =============================================
  if (errorReal) {
    tasaErrorReal.add(1);
    console.log(`   🔴 Error real detectado`);
  } else {
    tasaErrorReal.add(0);
    console.log(`   ✅ Sin errores reales (422/401 no cuentan)`);
  }
  
  sleep(2);
}

export function handleSummary(data) {
  return {
    'stdout': textSummary(data, { indent: ' ', enableColors: true }),
    [`reports/carga-${__ENV.PEAK_VUS || 10}-vus-${Date.now()}.json`]: JSON.stringify(data, null, 2),
  };
}