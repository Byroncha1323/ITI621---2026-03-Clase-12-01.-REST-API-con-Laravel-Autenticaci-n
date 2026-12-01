#!/usr/bin/env node
// Ejecuta Postman con Newman; solo persiste resultados permitidos, sin credenciales.
const fs = require('node:fs');
const path = require('node:path');
const newman = require('newman');
const root = path.resolve(__dirname, '..');
const reports = path.join(root, 'Comparacion/Evidencias/Postman');
const names = ['Sanctum', 'JWT', 'Passport', 'API-Key', 'Basic-Auth'];

async function main() {
  fs.mkdirSync(reports, { recursive: true });
  const results = [];
  for (const name of names) {
    const summary = await new Promise((resolve, reject) => {
      newman.run({
        collection: path.join(root, 'Postman', name + '.postman_collection.json'),
        environment: path.join(root, '.local/postman', name + '.postman_environment.json'),
        sslExtraCaCerts: path.join(root, '.local/localhost.crt'),
        insecure: false,
        reporters: [],
        timeoutRequest: 30000,
      }, (error, summary) => error ? reject(error) : resolve(summary));
    });
    const executions = summary.run.executions.map((execution) => {
      const url = new URL(execution.request.url.toString());
      // No conservar query strings: el caso negativo de JWT incluye un token.
      return {
        name: execution.item.name,
        method: execution.request.method,
        url: url.origin + url.pathname,
        code: execution.response?.code ?? null,
        time_ms: execution.response?.responseTime ?? null,
        request_error: Boolean(execution.requestError),
        tests: (execution.assertions || []).map(test => ({
          name: test.assertion,
          passed: !test.error && !test.skipped,
          skipped: Boolean(test.skipped),
        })),
      };
    });
    const tests = executions.flatMap(execution => execution.tests);
    const report = {
      project: name,
      tool: 'Newman ' + require('newman/package.json').version + ' / colecciones Postman',
      executed_at_utc: new Date().toISOString(),
      requests: executions.length,
      assertions: tests.length,
      assertions_passed: tests.filter(test => test.passed).length,
      failures: summary.run.failures.length,
      executions,
    };
    fs.writeFileSync(path.join(reports, name + '-postman.json'), JSON.stringify(report, null, 2) + '\n');
    results.push({project: name, requests: report.requests, assertions: report.assertions,
      assertions_passed: report.assertions_passed, failures: report.failures});
    console.log(`Postman ${name}: ${report.requests} solicitudes; ${report.assertions_passed}/${report.assertions} aserciones; ${report.failures} fallos.`);
    if (report.failures) {
      for (const execution of executions.filter(e => e.request_error || e.tests.some(t => !t.passed))) {
        console.error(`  ${execution.name}: HTTP ${execution.code}; pruebas fallidas: ${execution.tests.filter(t => !t.passed).map(t => t.name).join(', ')}`);
      }
    }
  }
  fs.writeFileSync(path.join(reports, 'resumen-postman.json'), JSON.stringify({
    fecha_utc: new Date().toISOString(), postman: results,
  }, null, 2) + '\n');
  if (results.some(result => result.failures)) process.exitCode = 1;
}
main().catch(() => {
  console.error('No se pudo ejecutar Newman. Compruebe instalación, entornos privados y servidores HTTPS.');
  process.exitCode = 1;
});
