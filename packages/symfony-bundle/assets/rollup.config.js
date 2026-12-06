import { cpSync } from 'node:fs';
import nodeResolve from '@rollup/plugin-node-resolve';
import { importMetaAssets } from '@web/rollup-plugin-import-meta-assets';

export default {
    input: 'src/index.js',
    output: {
        dir: 'dist',
        format: 'esm'
    },
    plugins: [
        nodeResolve({ browser: true }),
        importMetaAssets(),
        {
            name: 'copy-web-components-assets',
            writeBundle() {
                cpSync('node_modules/@biscuit-auth/web-components/dist/assets', 'dist/assets', { recursive: true });
            }
        }
    ]
};
