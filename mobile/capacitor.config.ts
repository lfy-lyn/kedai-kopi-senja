import type { CapacitorConfig } from '@capacitor/cli';

const config: CapacitorConfig = {
  appId: 'com.kedaikopisenja.app',
  appName: 'Kedai Kopi Senja',
  webDir: 'dist',

  // 	Mengizinkan komunikasi HTTP pada Android
  server: {
    cleartext: true,
  },

  //	Mengizinkan WebView HTTPS mengakses resource HTTP
  android: {
    allowMixedContent: true,
  },
};

export default config;