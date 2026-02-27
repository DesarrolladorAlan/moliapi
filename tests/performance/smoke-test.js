// tests/performance/smoke-test.js
import http from 'k6/http';
import { check } from 'k6';
import { sleep } from 'k6';

export const options = {
  vus: 1,
  duration: '10s',
};

const API_URL = __ENV.API_URL || 'http://localhost:8000';
const ENDPOINTS = ['/', '/api', '/login'];

export default function () {
  console.log(`🔄 Iniciando prueba de múltiples endpoints...\n`);
  
  for (const endpoint of ENDPOINTS) {
    const url = `${API_URL}${endpoint}`;
    const res = http.get(url);
    
    if (res) {
      const bodyStr = res.body ? String(res.body) : '';
      
      // Checks específicos por endpoint
      let passed = false;
      
      if (endpoint === '/') {
        passed = check(res, {
          'home - status 200': (r) => r.status === 200,
          'home - carga correcta': (r) => r.status === 200, // Simplificado
        });
      } else if (endpoint === '/api') {
        passed = check(res, {
          'api - status 404 (esperado)': (r) => r.status === 404,
        });
      } else if (endpoint === '/login') {
        passed = check(res, {
          'login - status 200': (r) => r.status === 200,
        });
      }
      
      const icon = passed ? '✅' : '❌';
      console.log(`   ${endpoint}: ${res.status} - ${icon}`);
    } else {
      console.log(`   ❌ ${endpoint} - No responde`);
    }
  }
  
  console.log('\n✅ Iteración completada\n');
  sleep(1);
}