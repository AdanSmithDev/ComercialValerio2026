import { spawn, spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

const port = process.argv[2];
if (!/^\d{4,5}$/.test(port ?? '')) throw new Error('Indica el puerto de pruebas.');

const directory = mkdtempSync(join(tmpdir(), 'cv-playwright-'));
const database = join(directory, 'database.sqlite');
const storage = join(directory, 'storage');
mkdirSync(join(storage, 'framework', 'views'), { recursive: true });
writeFileSync(database, '', { flag: 'wx' });

const env = {
    ...process.env,
    APP_ENV: 'testing',
    APP_CONFIG_CACHE: join(directory, 'config.php'),
    LARAVEL_STORAGE_PATH: storage,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: database,
    DB_URL: '',
    SESSION_DRIVER: 'cookie',
    SESSION_DOMAIN: '',
    SESSION_SECURE_COOKIE: 'false',
    WHATSAPP_PROVIDER: 'simulated',
    WHATSAPP_ALLOW_REAL_SENDS: 'false',
};

process.on('exit', () => rmSync(directory, { recursive: true, force: true }));

const seed = spawnSync('php', ['e2e/support/seed.php'], { env, stdio: 'inherit' });
if (seed.status !== 0) process.exit(seed.status ?? 1);

const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`, '--no-reload', '--no-interaction'], {
    env,
    stdio: 'inherit',
});
server.on('error', error => {
    console.error(error.message);
    process.exitCode = 1;
});
server.on('exit', code => { process.exitCode = code ?? 0; });

for (const signal of ['SIGINT', 'SIGTERM']) {
    process.once(signal, () => server.kill(signal));
}
