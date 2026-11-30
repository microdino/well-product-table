const { __ } = wp.i18n;
import { useEffect, useState } from 'react';
import {
	Button,
	Card,
	CardBody,
	CardFooter,
	CheckboxControl,
	Modal,
	SelectControl,
	Snackbar,
	Spinner,
	TextControl,
	ToggleControl,
	__experimentalHeading as Heading,
	__experimentalHStack as HStack,
	__experimentalNumberControl as NumberControl,
	__experimentalText as Text,
} from '@wordpress/components';
import useSaveShortcut from './useSaveShortcut';

const customColorLabels = {
	surface: __( 'Table background', 'well-product-table' ),
	subtle: __( 'Header and highlight background', 'well-product-table' ),
	text: __( 'Table text', 'well-product-table' ),
	border: __( 'Table border', 'well-product-table' ),
	accent: __( 'Buttons and links', 'well-product-table' ),
	'on-accent': __( 'Button text', 'well-product-table' ),
};

const SettingsSection = ( { title, description, children } ) => (
	<section className="prta-editor-section">
		<div className="prta-editor-section-heading">
			<Heading level={ 3 }>{ title }</Heading>
			{ description && <Text variant="muted">{ description }</Text> }
		</div>
		<div className="prta-editor-fields">{ children }</div>
	</section>
);

const Settings = () => {
	const [ settings, setSettings ] = useState( {} );
	const [ loading, setLoading ] = useState( true );
	const [ ready, setReady ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ notice, setNotice ] = useState( null );
	const [ confirmDataRemoval, setConfirmDataRemoval ] = useState( false );
	useEffect( () => {
		wp.apiFetch( { path: '/prta/v1/settings' } )
			.then( ( saved ) => {
				setSettings( saved );
				setReady( true );
			} )
			.catch( ( error ) =>
				setNotice( {
					status: 'error',
					message:
						error?.message ||
						__(
							'Unable to load settings. Reload the page to try again.',
							'well-product-table'
						),
				} )
			)
			.finally( () => setLoading( false ) );
	}, [] );
	const set = ( key, value ) =>
		setSettings( ( current ) => ( { ...current, [ key ]: value } ) );
	const saveSettings = async () => {
		setSaving( true );
		setNotice( null );
		try {
			const saved = await wp.apiFetch( {
				path: '/prta/v1/settings',
				method: 'POST',
				data: settings,
			} );
			setSettings( ( current ) => ( {
				...current,
				...saved,
				// Preserve edits made after this request started.
				...Object.fromEntries(
					Object.entries( current ).filter(
						( [ key, value ] ) =>
							! Object.is( value, settings[ key ] )
					)
				),
			} ) );
			setNotice( {
				status: 'success',
				message: __( 'Settings saved.', 'well-product-table' ),
			} );
		} catch ( error ) {
			setNotice( {
				status: 'error',
				message:
					error?.message ||
					__( 'Unable to save settings.', 'well-product-table' ),
			} );
		} finally {
			setSaving( false );
		}
	};
	const toggle = ( key, label ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			checked={ Boolean( settings[ key ] ) }
			onChange={ ( value ) => set( key, value ) }
		/>
	);
	const canSave = ready && ! loading;
	const customColors = settings.tableCustomColors ?? {};
	const customPaletteStyle = Object.fromEntries(
		Object.entries( customColors ).map( ( [ key, value ] ) => [
			`--prta-${ key }`,
			value,
		] )
	);
	useSaveShortcut( saveSettings, canSave, saving || confirmDataRemoval );
	return (
		<Card
			className="prta-editor-card"
			style={ { margin: '20px 20px 20px 0' } }
		>
			<CardBody>
				{ notice && (
					<div className="prta-admin-snackbar">
						<Snackbar
							className={ `adpro-snackbar is-${ notice.status }` }
							explicitDismiss={ notice.status === 'error' }
							onRemove={ () => setNotice( null ) }
						>
							{ notice.message }
						</Snackbar>
					</div>
				) }
				{ loading && <Spinner className="prta-admin-spinner" /> }
				<fieldset
					disabled={ loading || ! ready }
					style={ { border: 0, margin: 0, padding: 0, minWidth: 0 } }
				>
					<SettingsSection
						title={ __( 'Add to Cart', 'well-product-table' ) }
						description={ __(
							'Customize purchase controls for shortcode and shop page tables.',
							'well-product-table'
						) }
					>
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Add to Cart Text',
								'well-product-table'
							) }
							value={ settings.addToCartText ?? '' }
							onChange={ ( v ) => set( 'addToCartText', v ) }
						/>
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Multiple Add to Cart Text (Singular)',
								'well-product-table'
							) }
							help={ __(
								'Use {items} for quantity and {total} for the selected products’ total.',
								'well-product-table'
							) }
							value={ settings.multipleAddToCartSingular ?? '' }
							onChange={ ( v ) =>
								set( 'multipleAddToCartSingular', v )
							}
						/>
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Multiple Add to Cart Text (Plural)',
								'well-product-table'
							) }
							help={ __(
								'Use {items} for quantity and {total} for the selected products’ total.',
								'well-product-table'
							) }
							value={ settings.multipleAddToCartPlural ?? '' }
							onChange={ ( v ) =>
								set( 'multipleAddToCartPlural', v )
							}
						/>
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Add to Cart Location',
								'well-product-table'
							) }
							help={ __(
								'Position of the button for adding selected products.',
								'well-product-table'
							) }
							value={ settings.addToCartLocation ?? 'below' }
							onChange={ ( v ) => set( 'addToCartLocation', v ) }
							options={ [
								{
									value: 'above',
									label: __(
										'Above Table',
										'well-product-table'
									),
								},
								{
									value: 'below',
									label: __(
										'Below Table',
										'well-product-table'
									),
								},
								{
									value: 'all',
									label: __(
										'Above & Below Table',
										'well-product-table'
									),
								},
							] }
						/>
					</SettingsSection>
					<SettingsSection
						title={ __( 'Table Content', 'well-product-table' ) }
						description={ __(
							'Control table headings, product visibility, and content defaults.',
							'well-product-table'
						) }
					>
						{ toggle(
							'hideTableHeading',
							__( 'Hide table heading', 'well-product-table' )
						) }
						{ toggle(
							'stickyHeader',
							__( 'Show sticky header', 'well-product-table' )
						) }
						{ toggle(
							'showTableFooter',
							__(
								'Show table heading in bottom',
								'well-product-table'
							)
						) }
						{ toggle(
							'showHiddenProducts',
							__( 'Show hidden products', 'well-product-table' )
						) }
						{ toggle(
							'selectAllProducts',
							__(
								'Select all products form the table header',
								'well-product-table'
							)
						) }
						{ toggle(
							'showSearchBox',
							__(
								'Show Search box in table',
								'well-product-table'
							)
						) }
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Pagination type',
								'well-product-table'
							) }
							value={ settings.paginationType ?? 'default' }
							options={ [
								{
									value: 'default',
									label: __(
										'Default Pagination',
										'well-product-table'
									),
								},
								{
									value: 'infinite',
									label: __(
										'Infinite Scroll',
										'well-product-table'
									),
								},
							] }
							onChange={ ( value ) =>
								set( 'paginationType', value )
							}
						/>
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __( 'Date format', 'well-product-table' ) }
							value={ settings.dateFormat ?? 'default' }
							onChange={ ( value ) => set( 'dateFormat', value ) }
							options={ [
								{
									label: __(
										'WooCommerce default',
										'well-product-table'
									),
									value: 'default',
								},
								{
									label: __( 'Custom', 'well-product-table' ),
									value: 'custom',
								},
							] }
						/>
						{ settings.dateFormat === 'custom' && (
							<TextControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Custom date format',
									'well-product-table'
								) }
								value={ settings.customDateFormat ?? 'Y-m-d' }
								onChange={ ( value ) =>
									set( 'customDateFormat', value )
								}
								help={
									<>
										{ __(
											'Enter a PHP date format such as Y-m-d.',
											'well-product-table'
										) }{ ' ' }
										<a
											href="https://www.php.net/manual/en/datetime.format.php"
											target="_blank"
											rel="noopener noreferrer"
										>
											{ __(
												'PHP date format reference',
												'well-product-table'
											) }
										</a>
									</>
								}
							/>
						) }
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Empty results heading',
								'well-product-table'
							) }
							value={ settings.emptyResultsHeading ?? '' }
							onChange={ ( value ) =>
								set( 'emptyResultsHeading', value )
							}
						/>
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Empty results message',
								'well-product-table'
							) }
							value={ settings.emptyResultsMessage ?? '' }
							onChange={ ( value ) =>
								set( 'emptyResultsMessage', value )
							}
						/>
					</SettingsSection>
					<SettingsSection
						title={ __( 'Table Color', 'well-product-table' ) }
					>
						<fieldset
							className="prta-palette-options"
							aria-label={ __(
								'Table color palette',
								'well-product-table'
							) }
						>
							{ Object.entries( localize.tablePalettes ).map(
								( [ palette, name ] ) => (
									<label
										className="prta-palette-option"
										htmlFor={ `prta-table-palette-${ palette }` }
										key={ palette }
									>
										<span
											className="prta-color-palette prta-palette-preview"
											data-prta-palette={ palette }
											style={
												palette === 'custom'
													? customPaletteStyle
													: undefined
											}
											aria-hidden="true"
										/>
										<span className="prta-palette-label">
											<input
												id={ `prta-table-palette-${ palette }` }
												type="radio"
												name="prta-table-color"
												value={ palette }
												checked={
													( settings.tableColorPalette ??
														'classic' ) === palette
												}
												onChange={ () =>
													set(
														'tableColorPalette',
														palette
													)
												}
											/>
											{ name }
										</span>
									</label>
								)
							) }
						</fieldset>
						{ settings.tableColorPalette === 'custom' && (
							<div className="prta-custom-colors">
								{ Object.entries( customColorLabels ).map(
									( [ key, label ] ) => (
										<label
											key={ key }
											htmlFor={ `prta-custom-color-${ key }` }
										>
											<input
												id={ `prta-custom-color-${ key }` }
												type="color"
												value={ customColors[ key ] }
												onChange={ ( event ) => {
													const { value } =
														event.target;
													setSettings(
														( current ) => ( {
															...current,
															tableCustomColors: {
																...current.tableCustomColors,
																[ key ]: value,
															},
														} )
													);
												} }
											/>
											{ label }
										</label>
									)
								) }
							</div>
						) }
					</SettingsSection>
					<SettingsSection
						title={ __( 'Caching', 'well-product-table' ) }
						description={ __(
							'Configure caching.',
							'well-product-table'
						) }
					>
						{ toggle(
							'enableCaching',
							__( 'Enable Caching', 'well-product-table' )
						) }
						<NumberControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Cache Duration (Hours)',
								'well-product-table'
							) }
							value={ settings.cacheDuration ?? 10 }
							min={ 1 }
							disabled={ ! settings.enableCaching }
							onChange={ ( v ) => set( 'cacheDuration', v ) }
						/>
					</SettingsSection>
					<SettingsSection
						title={ __( 'Data Remove', 'well-product-table' ) }
					>
						<CheckboxControl
							__nextHasNoMarginBottom
							label={ __(
								'Permanently delete all Well Product Table settings and data when deleting the plugin',
								'well-product-table'
							) }
							help={ __(
								'Unchecked by default. Applies only when the plugin is deleted, not when it is deactivated.',
								'well-product-table'
							) }
							checked={ Boolean(
								settings.deleteDataOnUninstall
							) }
							onChange={ ( checked ) => {
								if ( checked ) {
									setConfirmDataRemoval( true );
								} else {
									set( 'deleteDataOnUninstall', false );
								}
							} }
						/>
					</SettingsSection>
				</fieldset>
			</CardBody>
			<CardFooter className="prta-editor-save-bar">
				<Button
					type="button"
					icon="saved"
					variant="primary"
					isBusy={ saving }
					disabled={ ! canSave || saving }
					onClick={ saveSettings }
				>
					{ __( 'Save Settings', 'well-product-table' ) }
				</Button>
			</CardFooter>
			{ confirmDataRemoval && (
				<Modal
					role="alertdialog"
					title={ __( 'Enable data removal?', 'well-product-table' ) }
					size="small"
					onRequestClose={ () => setConfirmDataRemoval( false ) }
				>
					<p>
						{ __(
							'If you save this setting and later delete the plugin in WordPress, all saved product tables and plugin settings will be permanently deleted.',
							'well-product-table'
						) }
					</p>
					<HStack justify="flex-end" spacing={ 2 }>
						<Button
							onClick={ () => setConfirmDataRemoval( false ) }
						>
							{ __( 'Cancel', 'well-product-table' ) }
						</Button>
						<Button
							variant="primary"
							isDestructive
							onClick={ () => {
								set( 'deleteDataOnUninstall', true );
								setConfirmDataRemoval( false );
							} }
						>
							{ __(
								'Enable data removal',
								'well-product-table'
							) }
						</Button>
					</HStack>
				</Modal>
			) }
		</Card>
	);
};
export default Settings;
