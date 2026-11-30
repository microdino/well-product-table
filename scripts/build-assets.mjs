import { build, context } from 'esbuild';

const args = process.argv.slice( 2 );
const watch = args.includes( '--watch' );
const shared = {
	bundle: true,
	outdir: 'assets',
	loader: { '.js': 'jsx', '.jsx': 'jsx' },
	minify: args.includes( '--minify' ),
	sourcemap: args.includes( '--sourcemap' ),
};

const configurations = [
	{
		...shared,
		entryPoints: {
			'js/backend': 'src/index.js',
			'css/components':
				'node_modules/@wordpress/components/build-style/style.css',
			'css/components-rtl':
				'node_modules/@wordpress/components/build-style/style-rtl.css',
		},
		jsx: 'automatic',
	},
	{
		...shared,
		entryPoints: { 'js/product-table-block': 'src/block/index.js' },
		alias: {
			react: './src/block/react.js',
			'@wordpress/components': './src/block/components.js',
		},
		jsxFactory: 'wp.element.createElement',
		jsxFragment: 'wp.element.Fragment',
	},
];

if ( watch ) {
	const contexts = await Promise.all(
		configurations.map( ( options ) => context( options ) )
	);
	await Promise.all(
		contexts.map( ( buildContext ) => buildContext.watch() )
	);
} else {
	await Promise.all( configurations.map( ( options ) => build( options ) ) );
}
