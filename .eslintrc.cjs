/**
 * ESLint – ACAD (JavaScript)
 * Usage: npx eslint assets/js --ext .js
 * Install: npm install -D eslint
 */
module.exports = {
  env: {
    browser: true,
    es2021: true,
  },
  parserOptions: {
    ecmaVersion: 2021,
    sourceType: 'script',
  },
  rules: {
    'no-unused-vars': ['warn', { argsIgnorePattern: '^_' }],
    'no-undef': 'warn',
    'no-console': 'off',
  },
  overrides: [
    {
      files: ['assets/js/**/*.js'],
      env: { browser: true },
    },
  ],
};
