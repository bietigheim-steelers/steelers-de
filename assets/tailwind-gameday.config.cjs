// Gleiche Farben und Schriften wie die Hauptseite, aber nur die Klassen des Magazins.
// Ohne die Plugins "typography" und "forms" der Hauptconfig: sie erzeugen globale Stile.
const base = require("./tailwind.config.cjs");

/** @type {import('tailwindcss').Config} */
module.exports = {
  ...base,
  content: ["../templates/gameday/**/*.twig", "./js/gameday.js"],
  plugins: [require("postcss-import"), require("autoprefixer")],
};
