import wordpress from '@wordpress/eslint-plugin';

export default [
	...wordpress.configs.recommended,
	{
		files: [ 'src/**/*.js' ],
		languageOptions: {
			globals: { localize: 'readonly' },
		},
		rules: {
			'no-undef': 'error',
			'no-unused-vars': 'error',
			'no-nested-ternary': 'off',
			'no-unused-expressions': 'off',
			'object-shorthand': 'off',
			eqeqeq: 'off',
			camelcase: 'off',
			'no-prototype-builtins': 'off',
			'@wordpress/no-unsafe-wp-apis': 'off',
			'@wordpress/no-unused-vars-before-return': 'off',
			'react-hooks/exhaustive-deps': 'off',
			'prettier/prettier': [ 'error', { endOfLine: 'auto' } ],
		},
	},
];
