
const {
    escapeFontIcon,
    processFontIcon,
} = window?.divi?.iconLibrary;

const {
    StyleDeclarations,
} = window?.divi?.styleLibrary;

export const iconStyleDeclaration = ({ attrValue }) => {

    const declarations = new StyleDeclarations({
        returnType: 'string',
        important: {
            'font-family': true,
        },
    });

    if (attrValue?.type) {
        const fontFamily = attrValue.type === 'fa' ? 'FontAwesome' : 'ETmodules';
        declarations.add('font-family', `'${fontFamily}'`);
    }

    if (attrValue?.weight) {
        declarations.add('font-weight', attrValue.weight);
    }

    if (attrValue?.unicode) {
        declarations.add('content', `'${escapeFontIcon(processFontIcon(attrValue.unicode))}'`);
    }


    return declarations.value;
};
