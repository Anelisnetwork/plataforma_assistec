const { StyleDeclarations } = window?.divi?.styleLibrary;

export const swatchAlignment = ({ attrValue }) => {
    const declarations = new StyleDeclarations({
        returnType: "string",
        important: true,
    });

    if (attrValue === "center") {

        declarations.add("float", "none");
        declarations.add("margin", "0 auto");

    } else if (attrValue === "right") {
        
        declarations.add("float", "right");
        declarations.add("margin", "0 0 0 auto");
    }

    return declarations.value;
};