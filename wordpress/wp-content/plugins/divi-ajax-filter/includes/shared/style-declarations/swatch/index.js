const { StyleDeclarations } = window?.divi?.styleLibrary;

export const swatchStyle = ({ attrValue }) => {
    const declarations = new StyleDeclarations({
        returnType: "string",
        important: true,
    });

    if (attrValue === "square") {
        declarations.add("border-radius", "0");
    }else {
        declarations.add("border-radius", "100%");
        declarations.add("overflow", "hidden");
    }

    return declarations.value;
};