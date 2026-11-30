import React, { useState, useEffect, useRef } from 'react';

// import $ from 'jquery';
// import 'select2';
// import 'select2/dist/css/select2.min.css';

const { SelectContainer } = window?.divi?.fieldLibrary;

function ExtendedSelectContainer({ attrs, options, defaultValue, onChange }) {
    const [selectedValue, setSelectedValue] = useState(defaultValue);

    const handleChange = (event) => {
        const newValue = event.target.value;
        setSelectedValue(newValue);
    
        // Call onChange with the newValue and additional info if needed
        if (onChange) {
            onChange({
                path: 'post.advanced.test.desktop.value',  // Specify the path to update
                value: newValue
            });
        }
    
    };
    

    return (
        <>
        <div id="et-vb-loop-advanced-test" className="divi-engine-select2" value={selectedValue}>
            <select onChange={handleChange}>
                {options.map(option => (
                    <option key={option.value} value={option.value}>{option.label}</option>
                ))}
            </select>
            </div>
        </>
    );
    
}


export default ExtendedSelectContainer;
