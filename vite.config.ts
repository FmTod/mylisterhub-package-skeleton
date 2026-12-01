import { fileURLToPath, URL } from 'node:url';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vite-plus';
import pkg from './package.json' with { type: 'json' };

// The host app provides every peer dependency, so the plugin never bundles a second copy.
const peers = Object.keys(pkg.peerDependencies);

const ignorePatterns = ['dist/**', 'vendor/**', 'build/**'];

export default defineConfig({
    plugins: [tailwindcss(), vue()],
    resolve: {
        alias: { '@': fileURLToPath(new URL('resources/js', import.meta.url)) },
    },
    build: {
        lib: {
            entry: 'resources/js/plugin.ts',
            formats: ['es'],
            fileName: 'plugin',
            cssFileName: 'plugin',
        },
        rolldownOptions: {
            external: (id) => peers.some((peer) => id === peer || id.startsWith(`${peer}/`)),
        },
        cssCodeSplit: false,
    },
    fmt: {
        // Oxfmt owns JS/TS/Vue/CSS only; release-please and GitHub write the rest in their own style.
        ignorePatterns: [...ignorePatterns, '**/*.md', '**/*.json', '**/*.yml', '**/*.yaml'],
        semi: true,
        tabWidth: 4,
        singleQuote: true,
        quoteProps: 'consistent',
        printWidth: 120,
    },
    lint: {
        plugins: ['oxc', 'typescript', 'unicorn', 'vue', 'import'],
        categories: { correctness: 'error' },
        env: { browser: true, es2024: true },
        ignorePatterns,
    },
});
