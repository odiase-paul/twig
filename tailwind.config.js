// export default {
//   content: ["./index.html", "./src/**/*.{js,ts,jsx,tsx}"],
//   theme: {
//     extend: {},
//   },
//   plugins: [],
// };

/** @type {import('tailwindcss').Config} */
export default {
  content: [
    "./templates/**/*.{twig,html}", // scan all twig templates
    "./index.php", // include main PHP file
    "./**/*.php", // include any other PHP files
  ],
  theme: {
    extend: {},
  },
  plugins: [],
};
