import { defineConfig } from "vite";

// Eigenes Bundle für das Spieltagsmagazin (files/js/gameday.js), wie vite-form.config.js
export default defineConfig({
  build: {
    outDir: "../files/js/",
    assetsDir: "./",
    emptyOutDir: false,
    rollupOptions: {
      input: {
        gameday: "./js/gameday.js",
      },
      output: {
        manualChunks: {},
        entryFileNames: "gameday.js",
      },
    },
  },
});
