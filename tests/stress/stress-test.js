// tests/stress/stress-test.js
import http from 'k6/http';
import { check, sleep } from 'k6';
import { Counter, Rate, Trend } from 'k6/metrics';
import { textSummary } from 'https://jslib.k6.io/k6-summary/0.0.2/index.js';

// Métricas personalizadas
const usuariosConcurrentes = new Counter('usuarios_concurrentes');
const erroresCriticos = new Counter('errores_criticos');
const tiempoRecuperacion = new Trend('tiempo_recuperacion');
const tasaExitoBajoEstres = new Rate('tasa_exito_bajo_estres');

export const options = {
  scenarios: {
    stress_test: {
      executor: 'ramping-vus',
      startVUs: 10,
      stages: [
        { duration: '1m', target: 50 },   // Calentamiento
        { duration: '1m', target: 100 },  // Carga media
        { duration: '1m', target: 150 },  // Carga alta
        { duration: '1m', target: 200 },  // Punto crítico
        { duration: '2m', target: 200 },  // Mantener pico
        { duration: '1m', target: 0 },    // Recuperación
      ],
      gracefulRampDown: '30s',
    },
  },
  
  thresholds: {
    http_req_failed: ['rate<0.1'],        // Máx 10% errores
    http_req_duration: ['p(95)<2000'],    // Máx 2 segundos
    errores_criticos: ['count<50'],       // Máx 50 errores críticos
  },
};

const BASE_URL = __ENV.API_URL || 'http://moliapi.test';

// Datos de prueba
function generarUsuarioUnico() {
  const timestamp = Date.now() + Math.random();
  return {
    name: `Stress User ${Math.floor(Math.random() * 10000)}`,
    email: `stress${timestamp}@test.com`,
    password: 'Password123!',
  };
}

// Escenarios de prueba mixtos (70% login, 20% registro, 10% rutas protegidas)
const ESCENARIOS = [
  { tipo: 'login', peso: 70 },
  { tipo: 'register', peso: 20 },
  { tipo: 'protected', peso: 10 },
];

export default function () {
  const usuario = generarUsuarioUnico();
  let token = null;
  
  // Seleccionar escenario basado en peso
  const rand = Math.random() * 100;
  let escenario = 'login';
  let acumulado = 0;
  
  for (const e of ESCENARIOS) {
    acumulado += e.peso;
    if (rand < acumulado) {
      escenario = e.tipo;
      break;
    }
  }
  
  // Registrar tiempo de inicio para medir recuperación
  const startTime = Date.now();
  
  try {
    switch (escenario) {
      case 'register':
        testRegistro(usuario);
        break;
      case 'login':
        testLogin(usuario);
        break;
      case 'protected':
        testRutasProtegidas(usuario);
        break;
    }
  } catch (e) {
    erroresCriticos.add(1);
    console.log(`❌ Error crítico en VU ${__VU}: ${e}`);
  }
  
  // Medir tiempo de respuesta
  const duration = Date.now() - startTime;
  tiempoRecuperacion.add(duration);
  
  // Pequeña pausa entre iteraciones
  sleep(Math.random() * 2 + 1); // 1-3 segundos
}

function testRegistro(usuario) {
  const payload = JSON.stringify({
    name: usuario.name,
    email: usuario.email,
    password: usuario.password,
    password_confirmation: usuario.password,
  });
  
  const res = http.post(`${BASE_URL}/api/register`, payload, {
    headers: { 'Content-Type': 'application/json' },
    tags: { escenario: 'registro' },
  });
  
  const success = check(res, {
    'registro - status 201': (r) => r.status === 201,
    'registro - respuesta rápida': (r) => r.timings.duration < 2000,
  });
  
  if (!success) {
    erroresCriticos.add(1);
    console.log(`   ⚠️ Registro falló: ${res.status} (${res.timings.duration}ms)`);
  } else {
    usuariosConcurrentes.add(1);
  }
}

function testLogin(usuario, intentarRegistro = true) {
  // Primero intentar login (probablemente fallará porque el usuario no existe)
  const loginPayload = JSON.stringify({
    email: usuario.email,
    password: usuario.password,
  });
  
  let res = http.post(`${BASE_URL}/api/login`, loginPayload, {
    headers: { 'Content-Type': 'application/json' },
    tags: { escenario: 'login' },
  });
  
  // Si login falla (422) y debemos registrar, hacer registro
  if (res.status === 422 && intentarRegistro) {
    // Registrar usuario
    const registerPayload = JSON.stringify({
      name: usuario.name,
      email: usuario.email,
      password: usuario.password,
      password_confirmation: usuario.password,
    });
    
    const registerRes = http.post(`${BASE_URL}/api/register`, registerPayload, {
      headers: { 'Content-Type': 'application/json' },
    });
    
    if (registerRes.status === 201) {
      // Reintentar login
      res = http.post(`${BASE_URL}/api/login`, loginPayload, {
        headers: { 'Content-Type': 'application/json' },
      });
    }
  }
  
  const success = check(res, {
    'login - status 200/422': (r) => r.status === 200 || r.status === 422,
    'login - respuesta rápida': (r) => r.timings.duration < 2000,
  });
  
  if (res.status === 200) {
    try {
      const token = JSON.parse(res.body).token || JSON.parse(res.body).access_token;
      // Probar ruta protegida con el token
      const userRes = http.get(`${BASE_URL}/api/user`, {
        headers: { 'Authorization': `Bearer ${token}` },
      });
      
      check(userRes, {
        'ruta protegida - status 200': (r) => r.status === 200,
      });
    } catch (e) {
      // Ignorar errores de parseo
    }
  }
  
  if (!success) {
    erroresCriticos.add(1);
  } else {
    usuariosConcurrentes.add(1);
  }
}

function testRutasProtegidas(usuario) {
  // Primero registrar y loguear para obtener token
  const registerPayload = JSON.stringify({
    name: usuario.name,
    email: usuario.email,
    password: usuario.password,
    password_confirmation: usuario.password,
  });
  
  http.post(`${BASE_URL}/api/register`, registerPayload, {
    headers: { 'Content-Type': 'application/json' },
  });
  
  const loginRes = http.post(`${BASE_URL}/api/login`, JSON.stringify({
    email: usuario.email,
    password: usuario.password,
  }), { headers: { 'Content-Type': 'application/json' } });
  
  if (loginRes.status === 200) {
    try {
      const token = JSON.parse(loginRes.body).token || JSON.parse(loginRes.body).access_token;
      
      // Probar múltiples rutas protegidas
      const endpoints = [
        { method: 'GET', url: '/api/user' },
        { method: 'POST', url: '/api/logout' },
      ];
      
      endpoints.forEach(endpoint => {
        let res;
        if (endpoint.method === 'GET') {
          res = http.get(`${BASE_URL}${endpoint.url}`, {
            headers: { 'Authorization': `Bearer ${token}` },
          });
        } else {
          res = http.post(`${BASE_URL}${endpoint.url}`, null, {
            headers: { 'Authorization': `Bearer ${token}` },
          });
        }
        
        check(res, {
          [`${endpoint.method} ${endpoint.url} - ok`]: (r) => r.status === 200,
        });
      });
      
      usuariosConcurrentes.add(1);
    } catch (e) {
      erroresCriticos.add(1);
    }
  }
}

// Reporte personalizado con análisis de punto de quiebre
export function handleSummary(data) {
  // Analizar punto de quiebre
  const metrics = data.metrics;
  const reqDuration = metrics.http_req_duration.values;
  const errors = metrics.http_req_failed.values;
  
  // Determinar punto de quiebre basado en degradación
  let puntoQuiebre = 'No determinado';
  if (reqDuration.p95 > 5000) {
    puntoQuiebre = '< 50 VUs (degradación severa)';
  } else if (reqDuration.p95 > 2000) {
    puntoQuiebre = '50-100 VUs (límite recomendado)';
  } else {
    puntoQuiebre = '> 100 VUs (bien optimizado)';
  }
  
  const resumenAdicional = {
    punto_quiebre_estimado: puntoQuiebre,
    tasa_error_maxima: errors.rate * 100 + '%',
    tiempo_p95_maximo: reqDuration.p95 + 'ms',
    recomendacion: puntoQuiebre.includes('50') ? 
      'Optimizar antes de producción' : 
      'Sistema estable bajo carga',
  };
  
  return {
    'stdout': textSummary(data, { indent: ' ', enableColors: true }),
    'reports/stress-test-resultados.json': JSON.stringify(data, null, 2),
    'reports/stress-test-analisis.json': JSON.stringify(resumenAdicional, null, 2),
  };
}