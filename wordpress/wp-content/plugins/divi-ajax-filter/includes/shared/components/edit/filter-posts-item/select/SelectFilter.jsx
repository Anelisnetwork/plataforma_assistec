import React, { useEffect, useRef  } from "react";
import "select2/dist/css/select2.min.css";
import "select2";
import $ from "jquery";
const SelectFilter = ({
  showLabel,
  label,
  name,
  id,
  num,
  catKey,
  showEmptyOptions,
  attrfilterCount,
  labelCss,
  options = [],
  value,
  placeholder = "Select...",
  multiple = false,
  enableSelect2 = false,
  filtertype,
  acfType,
  trueText,
  falseText
}) => {
const selectRef = useRef(null);  
useEffect(() => {  
if (enableSelect2 === "on" && selectRef.current) {
      const $select = $(selectRef.current);

      // Initialize select2
      $select.select2({
        placeholder: placeholder,
        allowClear: true,
        multiple: multiple,
        width: "100%",
      });

      // Set initial value
      if (value) {
        $select.val(value).trigger("change");
      }
      // Cleanup on unmount
      return () => {
        $select.select2("destroy");
      };
    }
  }, [enableSelect2, options, value, multiple, placeholder]);

  // If normal <select>
  return ( 
    <fieldset>
      {showLabel == "on" && (
        <legend className={`et_pb_contact_field_options_title ${labelCss}`}>{label}</legend>
      )}
      <p
        className="et_pb_contact_field divi-filter-item"
        data-type="select"
        data-filtertype="select"
        name={name}
        data-field_type="select"
        data-filter-option={catKey}
        data-filter-count={attrfilterCount}
        data-show-empty={showEmptyOptions}
        data-filter-name={catKey}
      >
      <label class="visually-hidden" 
      for={`${catKey}_${num}`}>
        {catKey}
      </label>
      <select
        ref={selectRef}
        id={`${catKey}_${num}`}
        name={`${catKey}_${num}`}
        data-filtertype={filtertype}
        data-field_type="select"
        data-name={catKey}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        multiple={multiple}
        className="divi-acf et_pb_contact_select"
      >
        <option value="">{placeholder}</option>
        {acfType === "true_false" ? (
          <>
            <option value="1">{trueText || "True"}</option>
            <option value="0">{falseText || "False"}</option>
          </>
        ) : (
        options.map((opt, idx) => {
          if (opt.type === "optgroup_start") {
            return (
              <optgroup key={idx} label={opt.label}>
                {/* children will follow until optgroup_end */}
              </optgroup>
            );
          } else if (opt.type === "optgroup_end") {
            return null; // handled above
          } else {
            return (
              <option key={opt.id} value={opt.value}>
                {opt.prefix}
                {opt.name}
              </option>
            );
          }
        }
        )
        )}
      </select>
      </p>
    </fieldset>
  );
};

export default SelectFilter;