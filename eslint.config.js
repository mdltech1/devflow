import js from '@eslint/js'
import vue from 'eslint-plugin-vue'
import globals from 'globals'

export default [
  { ignores: ['public/', 'vendor/', 'node_modules/', 'storage/'] },
  js.configs.recommended,
  ...vue.configs['flat/essential'],
  {
    files: ['resources/js/**/*.{js,vue}'],
    languageOptions: { globals: globals.browser },
    rules: {
      'vue/no-v-html': 'error',
      'vue/require-prop-types': 'error',
      eqeqeq: 'error',
    },
  },
]
