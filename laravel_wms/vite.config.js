import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import os from 'os';
// Function to get local IP address
function getLocalIp() {
    const interfaces = os.networkInterfaces();

    for (const interfaceName of Object.keys(interfaces)) {
        const networkInterface = interfaces[interfaceName];

        for (const iface of networkInterface) {
            // Skip internal and non-IPv4 addresses
            if (iface.family === 'IPv4' && !iface.internal) {
                console.log(`Found IP: ${iface.address} on interface: ${interfaceName}`);
                return iface.address;
            }
        }
    }

    // Fallback to default
    console.warn('No external IP found, using localhost');
    return 'localhost';
}

// Get current IP dynamically
const currentIp = getLocalIp();
const port = 5173;
const laravelPort = process.env.APP_PORT || 8001;

export default defineConfig({
    define: {
        // enable hydration mismatch details in production build
        __VUE_PROD_HYDRATION_MISMATCH_DETAILS__: 'true'
    },
    plugins: [
        laravel({
            input: 'resources/js/app.ts',
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    server: {
        host: '0.0.0.0',
        port: 5173,
        hmr: {
            //host: 'localhost',
            host: currentIp,
        },
        // Enable CORS for network access
        cors: true,
        // Allow connections from any host
        strictPort: false,
    },
    build: {
        rollupOptions: {
            output:{
                manualChunks(id) {
                    if (id.includes('node_modules')) {
                        return id.toString().split('node_modules/')[1].split('/')[0].toString();
                    }
                }
            }
        }
    },
});
