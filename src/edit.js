import { __, sprintf } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	ExternalLink,
	Notice,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	Spinner,
	TextControl,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';

const EMBED_BASE = 'https://www.gudform.com';
const MIN_HEIGHT = 200;
const MAX_HEIGHT = 4000;
const DEFAULT_HEIGHT = 600;

function sanitizeSlug( value ) {
	if ( ! value ) {
		return '';
	}
	return String( value )
		.toLowerCase()
		.replace( /[^a-z0-9_-]/g, '' )
		.slice( 0, 100 );
}

export default function Edit( { attributes, setAttributes } ) {
	const slug = attributes.slug || '';
	const height = attributes.height || DEFAULT_HEIGHT;
	const [ forms, setForms ] = useState( [] );
	const [ configured, setConfigured ] = useState( false );
	const [ loading, setLoading ] = useState( true );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		let cancelled = false;

		apiFetch( { path: '/gudform/v1/forms' } )
			.then( ( data ) => {
				if ( cancelled ) {
					return;
				}
				setForms( Array.isArray( data.forms ) ? data.forms : [] );
				setConfigured( Boolean( data.configured ) );
				setError( '' );
			} )
			.catch( ( err ) => {
				if ( cancelled ) {
					return;
				}
				setForms( [] );
				setConfigured( false );
				setError(
					err && err.message
						? err.message
						: __( 'Could not load forms.', 'gudform' )
				);
			} )
			.finally( () => {
				if ( ! cancelled ) {
					setLoading( false );
				}
			} );

		return () => {
			cancelled = true;
		};
	}, [] );

	const blockProps = useBlockProps( {
		className: 'gudform-embed',
	} );

	const formOptions = [
		{
			label: __( 'Select a form', 'gudform' ),
			value: '',
		},
		...forms
			.filter( ( form ) => form && form.slug )
			.map( ( form ) => {
				const title = form.title || form.slug;
				const label =
					form.status && form.status !== 'PUBLISHED'
						? `${ title } (${ form.status })`
						: title;
				return { label, value: form.slug };
			} ),
	];

	const src = slug
		? `${ EMBED_BASE }/f/${ encodeURIComponent( slug ) }?embed=1`
		: '';

	const settingsUrl = 'options-general.php?page=gudform';

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Form', 'gudform' ) }
					initialOpen={ true }
				>
					{ loading && <Spinner /> }
					{ ! loading && configured && forms.length > 0 && (
						<SelectControl
							label={ __( 'Form', 'gudform' ) }
							value={ slug }
							options={ formOptions }
							onChange={ ( value ) =>
								setAttributes( { slug: sanitizeSlug( value ) } )
							}
						/>
					) }
					<TextControl
						label={ __( 'Form slug', 'gudform' ) }
						help={ __(
							'Last part of the form URL, for example k2m9x4qa from https://www.gudform.com/f/k2m9x4qa',
							'gudform'
						) }
						value={ slug }
						onChange={ ( value ) =>
							setAttributes( { slug: sanitizeSlug( value ) } )
						}
					/>
					{ ! loading && ! configured && (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Add a GudForm API key under Settings > GudForm to pick from your forms. You can still paste a slug.',
								'gudform'
							) }{ ' ' }
							<ExternalLink href={ settingsUrl }>
								{ __( 'Open settings', 'gudform' ) }
							</ExternalLink>
						</Notice>
					) }
					{ error && (
						<Notice status="error" isDismissible={ false }>
							{ error }
						</Notice>
					) }
					<RangeControl
						label={ __( 'Initial height (pixels)', 'gudform' ) }
						help={ __(
							'The iframe grows when the form posts a resize message.',
							'gudform'
						) }
						value={ height }
						min={ MIN_HEIGHT }
						max={ MAX_HEIGHT }
						onChange={ ( value ) =>
							setAttributes( {
								height: value || DEFAULT_HEIGHT,
							} )
						}
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ ! slug && (
					<Placeholder
						icon="feedback"
						label={ __( 'GudForm', 'gudform' ) }
						instructions={ __(
							'Choose a form from the sidebar, or paste the slug from the form URL.',
							'gudform'
						) }
					>
						{ loading && <Spinner /> }
						{ ! loading && configured && forms.length > 0 && (
							<SelectControl
								label={ __( 'Form', 'gudform' ) }
								hideLabelFromVision={ true }
								value={ slug }
								options={ formOptions }
								onChange={ ( value ) =>
									setAttributes( {
										slug: sanitizeSlug( value ),
									} )
								}
							/>
						) }
						<TextControl
							label={ __( 'Form slug', 'gudform' ) }
							value={ slug }
							onChange={ ( value ) =>
								setAttributes( { slug: sanitizeSlug( value ) } )
							}
						/>
					</Placeholder>
				) }
				{ slug && (
					<Disabled>
						<iframe
							src={ src }
							title={ sprintf(
								/* translators: %s: form slug */
								__( 'GudForm: %s', 'gudform' ),
								slug
							) }
							height={ height }
							style={ {
								width: '100%',
								border: 0,
								height: `${ height }px`,
							} }
							data-gudform-embed="1"
						/>
					</Disabled>
				) }
			</div>
		</>
	);
}
