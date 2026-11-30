const { StyleDeclarations } = window?.divi?.styleLibrary;

export const filterOptionLabelSpacingStyle = ( { attrValue } ) => {
	const declarations = new StyleDeclarations( {
		returnType: 'string',
	} );

	if ( ! attrValue ) return;

	const margin = attrValue?.margin;
	const padding = attrValue?.padding;

	if ( margin ) {
		if ( margin?.top ) {
			declarations.add( 'margin-top', margin?.top );
		}
		if ( margin?.right ) {
			declarations.add( 'margin-right', margin?.right );
		}
		if ( margin?.bottom ) {
			declarations.add( 'margin-bottom', margin?.bottom );
		}
		if ( margin?.left ) {
			declarations.add( 'margin-left', margin?.left );
		}
	}

	if ( padding ) {
		if ( padding?.top ) {
			declarations.add( 'padding-top', padding?.top );
		}
		if ( padding?.right ) {
			declarations.add( 'padding-right', padding?.right );
		}
		if ( padding?.bottom ) {
			declarations.add( 'padding-bottom', padding?.bottom );
		}
	}

	return declarations.value;
};