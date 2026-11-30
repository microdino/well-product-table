import { defaults, TableSettingsFields } from '../dashboard/Single';
import { GlobalSettingsFields } from '../dashboard/Settings';
import metadata from '../../includes/block.json';

const { __ } = wp.i18n;
const { InspectorControls, useBlockProps } = wp.blockEditor;
const { Notice, PanelBody, Spinner, TabPanel } = wp.components;
const { RawHTML, useEffect, useState } = wp.element;

const title = __( 'Product Table', 'well-product-table' );
const tabs = [
	{ name: 'table', title: __( 'General', 'well-product-table' ) },
	{ name: 'global', title: __( 'Advanced', 'well-product-table' ) },
];

const Preview = ( { tableSettings, globalSettings, clientId } ) => {
	const [ preview, setPreview ] = useState( null );
	useEffect( () => {
		const request = new AbortController();
		const timer = window.setTimeout( async () => {
			try {
				const response = await wp.apiFetch( {
					path: '/prta/v1/block-preview',
					method: 'POST',
					data: { tableSettings, globalSettings, instance: clientId },
					signal: request.signal,
				} );
				if ( ! request.signal.aborted ) {
					setPreview( response );
				}
			} catch ( error ) {
				if ( ! request.signal.aborted ) {
					setPreview( {
						error:
							error?.message ||
							__(
								'Unable to load the product table preview.',
								'well-product-table'
							),
					} );
				}
			}
		}, 200 );
		return () => {
			window.clearTimeout( timer );
			request.abort();
		};
	}, [ tableSettings, globalSettings, clientId ] );

	if ( ! preview ) {
		return <Spinner className="prta-block-preview-spinner" />;
	}
	if ( preview.error ) {
		return (
			<Notice status="error" isDismissible={ false }>
				{ preview.error }
			</Notice>
		);
	}
	return <RawHTML>{ preview.html }</RawHTML>;
};

const Edit = ( { attributes, setAttributes, clientId } ) => {
	const [ error, setError ] = useState( '' );
	const { defaults: globalDefaults, palettes } = window.prtaBlockSettings;
	const { tableSettings, globalSettings: blockGlobals } = attributes;
	const global = {
		...globalDefaults,
		...blockGlobals,
		tableCustomColors: {
			...globalDefaults.tableCustomColors,
			...blockGlobals?.tableCustomColors,
		},
	};
	const settings = {
		...defaults,
		productsPerPage: global.productsPerPage,
		descriptionLength: global.descriptionLength,
		...tableSettings,
	};
	const blockProps = useBlockProps( {
		className: 'prta-block-preview',
	} );

	const set = ( group, key, value ) => {
		if ( key === 'columns' && ! value.length ) {
			setError(
				__( 'Select at least one table column.', 'well-product-table' )
			);
			return;
		}
		const limits = {
			productsPerPage: [ 1, 1000 ],
			titleLength: [ 0, 10000 ],
			descriptionLength: [ 0, 10000 ],
		};
		const bounds = limits[ key ];
		if (
			bounds &&
			( ! Number.isInteger( value ) ||
				value < bounds[ 0 ] ||
				value > bounds[ 1 ] )
		) {
			setError(
				__(
					'Enter a valid whole number for each numeric setting.',
					'well-product-table'
				)
			);
			return;
		}
		if ( key === 'customDateFormat' && ! value.trim() ) {
			setError(
				__( 'Enter a custom date format.', 'well-product-table' )
			);
			return;
		}
		setError( '' );
		setAttributes( {
			[ group ]: { ...attributes[ group ], [ key ]: value },
		} );
	};

	return (
		<>
			<InspectorControls>
				<PanelBody title={ title } className="prta-block-sidebar">
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					<TabPanel
						className="prta-block-settings-tabs"
						initialTabName="table"
						tabs={ tabs }
					>
						{ ( tab ) =>
							tab.name === 'table' ? (
								<TableSettingsFields
									settings={ settings }
									set={ ( key, value ) =>
										set( 'tableSettings', key, value )
									}
									showProductFilter
									queryPath="/prta/v1/block-query-options"
								/>
							) : (
								<GlobalSettingsFields
									settings={ global }
									set={ ( key, value ) =>
										set( 'globalSettings', key, value )
									}
									palettes={ palettes }
									idPrefix={ `prta-block-${ clientId }` }
								/>
							)
						}
					</TabPanel>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<Preview
					tableSettings={ tableSettings }
					globalSettings={ blockGlobals }
					clientId={ clientId }
				/>
			</div>
		</>
	);
};

wp.blocks.registerBlockType( metadata.name, {
	...metadata,
	title,
	description: __(
		'Display a searchable WooCommerce product table with its own settings.',
		'well-product-table'
	),
	edit: Edit,
	save: () => null,
} );
