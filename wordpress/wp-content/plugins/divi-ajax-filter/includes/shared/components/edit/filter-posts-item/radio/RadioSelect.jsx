import React from "react";

export default function RadioSelect({
  num,
  catKey,
  filterName,
  showEmptyOptions,
  attrfilterCount,
  type,
  acfName,
  radioSelectType,
  labelCss,
  label,
  showLabel,
  name,
  placeholder = "Select an option",
  options,
  value
}) {
  console.log(options);
  return ( 
      <>
      {showLabel == "on" && (
      <p className={`et_pb_contact_field_options_title ${labelCss}`}>{label}</p>
      )}
      <p className="et_pb_contact_field divi-filter-item" 
      data-type={radioSelectType} 
      name={acfName} 
      data-field_type="select" 
      data-filtertype={type} 
      data-filter-option={acfName} 
      data-filter-count={attrfilterCount} 
      data-show-empty={showEmptyOptions} 
      data-filter-name={filterName}>
      <select
        name={`${catKey}_${num}`}
        data-filtertype="divi-checkboxsingle"
        data-field_type="select"
        className="divi-acf et_pb_contact_select"
        name={`${catKey}_${num}`}
        data-name={acfName}
        value={value ?? ""}
      >
        <option value="">{placeholder}</option>
        {options.map((opt, idx) => {
          if (opt.type === "optgroup_start") {
            return (
              <optgroup key={`group-${idx}`} label={opt.label || ""}></optgroup>
            );
          }
          if (opt.type === "optgroup_end") {
            return null; // React auto-closes optgroup
          }
          return (
            <option key={opt.id} id={opt.id} value={opt.value}>
              {opt.name}
            </option>
          );
        })}
      </select>
      </p>
      </>
  );
}
