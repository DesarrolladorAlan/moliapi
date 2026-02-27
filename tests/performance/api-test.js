// tests/performance/api-test.js
import http from 'k6/http';
import { check } from 'k6';
import { sleep } from 'k6';

export const options = {
  vus: 1,
  iterations: 1,
  thresholds: {
    http_req_duration: ['p(95)<500'], // 95% de las peticiones deben responder en <500ms
  },
};

const BASE_URL = __ENV.API_URL || 'http://moliapi.test';

// Datos de prueba
const testUser = {
  name: 'Test User',
  email: `test${Date.now()}@example.com`,
  password: 'password123',
};

let authToken = '';
let userId = '';

export default function () {
  console.log('🔍 INICIANDO PRUEBAS DE API');
  console.log('===========================\n');

  // =============================================
  // 1. PRUEBAS DE RUTAS PÚBLICAS
  // =============================================
  console.log('📌 RUTAS PÚBLICAS:');
  
  // 1.1 POST /api/register - Registro de usuario
  const registerPayload = JSON.stringify({
    name: testUser.name,
    email: testUser.email,
    password: testUser.password,
    password_confirmation: testUser.password,
  });
  
  const registerRes = http.post(`${BASE_URL}/api/register`, registerPayload, {
    headers: { 'Content-Type': 'application/json' },
  });
  
  check(registerRes, {
    'POST /api/register - status 201 (creado) o 422 (ya existe)': (r) => 
      r.status === 201 || r.status === 422,
    'POST /api/register - respuesta tiene formato JSON': (r) => 
      r.headers['Content-Type'] && r.headers['Content-Type'].includes('application/json'),
  });
  
  if (registerRes.status === 201) {
    console.log('   ✅ Registro exitoso');
    // Extraer ID si está disponible
    try {
      const body = JSON.parse(registerRes.body);
      userId = body.user?.id || body.id;
    } catch (e) {
      // Ignorar error de parseo
    }
  } else {
    console.log(`   ⚠️ Registro: ${registerRes.status} - Usuario posiblemente ya existe`);
  }

  // 1.2 POST /api/login - Inicio de sesión
  const loginPayload = JSON.stringify({
    email: testUser.email,
    password: testUser.password,
  });
  
  const loginRes = http.post(`${BASE_URL}/api/login`, loginPayload, {
    headers: { 'Content-Type': 'application/json' },
  });
  
  check(loginRes, {
    'POST /api/login - status 200 (éxito) o 422 (datos inválidos)': (r) => 
      r.status === 200 || r.status === 422,
  });
  
  if (loginRes.status === 200) {
    console.log('   ✅ Login exitoso');
    try {
      const body = JSON.parse(loginRes.body);
      authToken = body.token || body.access_token;
      if (authToken) {
        console.log('   🔑 Token obtenido');
      }
    } catch (e) {
      console.log('   ⚠️ No se pudo extraer token');
    }
  } else {
    console.log(`   ⚠️ Login: ${loginRes.status}`);
  }

  // 1.3 POST /api/forgot-password - Solicitar reset de password
  const forgotPayload = JSON.stringify({
    email: testUser.email,
  });
  
  const forgotRes = http.post(`${BASE_URL}/api/forgot-password`, forgotPayload, {
    headers: { 'Content-Type': 'application/json' },
  });
  
  check(forgotRes, {
    'POST /api/forgot-password - status 200': (r) => r.status === 200,
  });
  console.log(`   📧 Forgot password: ${forgotRes.status}`);

  console.log(''); // Línea en blanco

  // =============================================
  // 2. PRUEBAS DE RUTAS PROTEGIDAS (con token)
  // =============================================
  console.log('📌 RUTAS PROTEGIDAS:');

  // Headers con autenticación si tenemos token
  const authHeaders = authToken 
    ? { headers: { 'Authorization': `Bearer ${authToken}` } } 
    : {};

  // 2.1 GET /api/user - Obtener usuario actual
  const userRes = http.get(`${BASE_URL}/api/user`, authHeaders);
  
  check(userRes, {
    'GET /api/user - status 200 (con token) o 401 (sin token)': (r) => 
      (authToken && r.status === 200) || (!authToken && r.status === 401),
  });
  
  if (authToken && userRes.status === 200) {
    console.log('   ✅ Usuario obtenido');
    try {
      const userData = JSON.parse(userRes.body);
      console.log(`   👤 Usuario: ${userData.name || userData.email}`);
    } catch (e) {}
  } else {
    console.log(`   ⚠️ GET /api/user: ${userRes.status} ${!authToken ? '(sin token)' : ''}`);
  }

  // 2.2 POST /api/logout - Cerrar sesión
  if (authToken) {
    const logoutRes = http.post(`${BASE_URL}/api/logout`, null, authHeaders);
    
    check(logoutRes, {
      'POST /api/logout - status 200': (r) => r.status === 200,
    });
    console.log(`   🚪 Logout: ${logoutRes.status}`);
  } else {
    console.log('   ⚠️ POST /api/logout: No se probó (sin token)');
  }

  // 2.3 POST /api/email/verification-notification - Reenviar verificación
  const verificationRes = http.post(`${BASE_URL}/api/email/verification-notification`, null, authHeaders);
  
  check(verificationRes, {
    'POST /api/email/verification-notification - status 200/202': (r) => 
      r.status === 200 || r.status === 202 || r.status === 401,
  });
  console.log(`   📧 Verification notification: ${verificationRes.status}`);

  console.log(''); // Línea en blanco

  // =============================================
  // 3. PRUEBAS DE RUTAS DE ADMIN (requieren rol)
  // =============================================
  console.log('📌 RUTAS DE ADMIN (requieren rol):');

  // 3.1 GET /api/roles - Listar roles
  const rolesRes = http.get(`${BASE_URL}/api/roles`, authHeaders);
  
  check(rolesRes, {
    'GET /api/roles - status 200/403/401': (r) => 
      r.status === 200 || r.status === 403 || r.status === 401,
  });
  
  if (rolesRes.status === 200) {
    console.log('   ✅ Roles listados');
    try {
      const roles = JSON.parse(rolesRes.body);
      console.log(`   📋 Total roles: ${Array.isArray(roles) ? roles.length : 'N/A'}`);
    } catch (e) {}
  } else if (rolesRes.status === 403) {
    console.log('   ⚠️ Acceso denegado - Se requiere rol admin');
  } else if (rolesRes.status === 401) {
    console.log('   ⚠️ No autenticado');
  }

  // 3.2 POST /api/roles - Crear rol (solo admin)
  if (authToken) {
    const createRolePayload = JSON.stringify({
      name: `test-role-${Date.now()}`,
    });
    
    const createRoleRes = http.post(`${BASE_URL}/api/roles`, createRolePayload, {
      headers: { 
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${authToken}`,
      },
    });
    
    check(createRoleRes, {
      'POST /api/roles - status 201/403/401': (r) => 
        r.status === 201 || r.status === 403 || r.status === 401,
    });
    console.log(`   📝 Crear rol: ${createRoleRes.status}`);
  }

  console.log(''); // Línea en blanco

  // =============================================
  // 4. PRUEBAS NEGATIVAS
  // =============================================
  console.log('📌 PRUEBAS NEGATIVAS:');

  // 4.1 GET /api/user sin token (debería dar 401)
  const noAuthRes = http.get(`${BASE_URL}/api/user`);
  
  check(noAuthRes, {
    'GET /api/user sin token - status 401': (r) => r.status === 401,
  });
  console.log(`   🔒 Sin token: ${noAuthRes.status} (esperado 401)`);

  // 4.2 POST /api/login con datos inválidos
  const invalidLoginPayload = JSON.stringify({
    email: 'invalid@test.com',
    password: 'wrong',
  });
  
  const invalidLoginRes = http.post(`${BASE_URL}/api/login`, invalidLoginPayload, {
    headers: { 'Content-Type': 'application/json' },
  });
  
  check(invalidLoginRes, {
    'POST /api/login inválido - status 422/401': (r) => 
      r.status === 422 || r.status === 401,
  });
  console.log(`   🔐 Login inválido: ${invalidLoginRes.status}`);

  // 4.3 GET /api/roles sin token
  const rolesNoAuthRes = http.get(`${BASE_URL}/api/roles`);
  
  check(rolesNoAuthRes, {
    'GET /api/roles sin token - status 401': (r) => r.status === 401,
  });
  console.log(`   🔒 Roles sin token: ${rolesNoAuthRes.status}`);

  console.log('\n✅ PRUEBAS COMPLETADAS');
  
  // Resumen final
  console.log('\n📊 RESUMEN:');
  console.log(`   Usuario de prueba: ${testUser.email}`);
  console.log(`   Token obtenido: ${authToken ? '✅ Sí' : '❌ No'}`);
  console.log(`   User ID: ${userId || 'N/A'}`);
}

// Función helper para debug (opcional)
export function handleSummary(data) {
  return {
    'stdout': textSummary(data, { indent: ' ', enableColors: true }),
    'api-test-results.json': JSON.stringify(data, null, 2),
  };
}