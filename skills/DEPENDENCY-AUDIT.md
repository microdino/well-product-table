# Development dependency audit

The project uses esbuild for build and watch tasks. It has JavaScript/JSX and plain CSS, with no Gulp tasks, Sass sources, or TypeScript sources.

## Retained

- Build: esbuild.
- Source imports: @wordpress/components, React, and React DOM are bundled into the admin JavaScript. The build uses the automatic JSX runtime so the bundle works independently of a global React object.
- Linting: @wordpress/eslint-plugin and ESLint share a flat config. The WordPress plugin supplies eslint-plugin-react and JSX accessibility rules.
- Formatting: @wordpress/prettier-config, prettier (wp-prettier alias).
- Packaging: yazl creates an installable ZIP with an explicit plugin root and curated contents. It has one runtime dependency.

## Removed direct dependencies

- @types/react
- @babel/core
- @babel/eslint-parser
- @babel/preset-react
- @wordpress/babel-preset-default
- babel-loader
- concurrently
- cross-env
- css-loader
- del
- gulp
- gulp-autoprefixer
- gulp-clean-css
- gulp-concat
- gulp-sass
- gulp-terser
- gulp-zip
- path
- sass
- sass-loader
- style-loader
- terser-webpack-plugin
- webpack
- webpack-bundle-analyzer
- webpack-cli
- typescript
- eslint-plugin-react as a direct dependency

The Webpack configs and their Babel config were removed because npm scripts use esbuild. Gulp and its plugins have no tasks. Sass and its loaders have no Sass sources. cross-env, del, and webpack-bundle-analyzer have no active usage. path is built into Node.js. `npm run dev` runs esbuild watch directly and replaces the duplicate `watch` script. `@types/react` and TypeScript can remain as transitive tooling dependencies.

The lockfile was synchronized, also removing its stale @wordpress/block-editor root dependency. TypeScript remains installed only through the lint toolchain's peer requirements. Some removed direct packages may remain as dependencies of retained tooling.

## Verification

- Node.js 26.13.0 is pinned in `.nvmrc`. The clean install resolved WordPress Components 45.0.0, React and React DOM 19.3.1, esbuild 0.28.2, WordPress ESLint Plugin 28.2.0, and wp-prettier 3.9.6.
- ESLint 9.39.5 was selected because the installed WordPress lint stack still pulls in peers that warn when resolved with ESLint 10. This release of ESLint 9 is marked unsupported by npm. The flat config is ready for the next compatible peer update.
- `npm ci` and `npm ls --depth=0` pass with the updated lockfile.
- `npm run build:zip` runs ESLint, builds the admin bundle, and creates `dist/well-product-table-1.0.0.zip`.
- The ZIP includes the plugin entry point, PHP classes, templates, compiled assets, readable source, build manifests, Node version, and ESLint flat config. It excludes `node_modules`, tests, development notes, and the unused JavaScript source map.
