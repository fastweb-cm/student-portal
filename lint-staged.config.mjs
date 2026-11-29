import path from 'node:path';

const SERVICE = 'web'; // from `docker compose config --services`

// Run as your own user so files written in the container aren't owned by root on your machine
const PHP = `docker compose exec -T -u ${process.getuid()}:${process.getgid()} ${SERVICE}`;

const rel = (files) => files.map((f) => `"${path.relative(process.cwd(), f)}"`);
const cmd = (...parts) => parts.flat().filter(Boolean).join(' ');

export default {
    '*.php': (files) => [
        cmd(PHP, 'vendor/bin/parallel-lint', rel(files)),
        cmd(PHP, 'vendor/bin/php-cs-fixer fix --config=.php-cs-fixer.dist.php --path-mode=intersection', rel(files)),
    ],
    '*.{js,css,json,yml,yaml,md}': 'prettier --write',
};
