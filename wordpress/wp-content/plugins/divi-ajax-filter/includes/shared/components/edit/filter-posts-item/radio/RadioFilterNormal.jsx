import React from "react";

const RadioFilterNormal = ({
  subCatPrefix,
  catSubCollapsiblePrevent,
  subCatIndent,
  swatches,
  label,
  showLabel,
  name,
  options = [],
  value,
  multiple = false,
  style = "normal",
  showAll = true,
  allLabel = "All",
  allImage = "",
  onChange,
  diviStyle,
  radioStyle,
  showEmptyOptions,
  filterLimitClass,
  filterLimitHeight,
  maxHeight,
  catKey,
  attrfilterCount,
  catParentData,
  hideAll,
  displayCurrentTermsOnly,
  num,
  swatchEnableName
}) => {
function parseStyleString(styleString, overridePadding) {
  if (!styleString) return {};

  // Clean string like before
  const clean = styleString
    .replace(/^style=['"]?/, "")
    .replace(/['"]?$/, "")
    .trim();

  const style = {};

  // Split by ";" and parse each property
  clean.split(";").forEach(rule => {
    if (!rule.trim()) return;
    const [prop, value] = rule.split(":");
    if (prop && value) {
      const jsProp = prop
        .trim()
        .replace(/-([a-z])/g, (_, letter) => letter.toUpperCase()); // camelCase
      style[jsProp] = value.trim();
    }
  });
  console.log(style.paddingLeft);
  // Override paddingLeft if provided and not 24px
  if (overridePadding != "24px" && style.paddingLeft !== '0px') {
    style.paddingLeft = overridePadding;
  }

  return style;
}


  const checkboxtype = radioStyle === "checkbox" 
  ? "divi-checkboxmulti" 
  : "divi-checkboxsingle";
  const emptyClass = showEmptyOptions === "on" ? "show-empty" : "";

  const handleChange = (val, checked) => {
    if (multiple) {
      if (checked) {
        onChange([...(value || []), val]);
      } else {
        onChange((value || []).filter((v) => v !== val));
      }
    } else {
      onChange(val);
    }
  };

  return (
    <div
      className={`et_pb_contact_field ${
        style === "image_swatch" ? "divi-swatch" : ""
      }`}
      data-type="radio"
      data-filtertype="radio" 
    >
      <div className={`et_pb_contact_field_options_wrapper radio-choice-${diviStyle} divi-radio-${style}`}>
        <fieldset>
          {showLabel == "on" && (
          <legend className="et_pb_contact_field_options_title">{label}</legend>
          )}
          <div 
          className={`et_pb_contact_field_options_list divi-filter-item ${checkboxtype} ${emptyClass} ${filterLimitClass}`}
          data-filter-count={attrfilterCount} 
          data-show-empty={showEmptyOptions} 
          data-filter-option={catKey} 
          data-filter-name={catKey} 
          data-limitsize={`${maxHeight}`}
          style={{ maxHeight: `${maxHeight}` }}
          {...catParentData}
          >
            {/* "All" option */}
            {hideAll!= 'on' && displayCurrentTermsOnly == "off" && (
              <span className="et_pb_contact_field_radio">
                <input
                  type={radioStyle}
                  id={`${catKey}_all_${num}`}
                  className="divi-acf input option-all"
                  value=""
                  data-required_mark="required"
                  data-filtertype={checkboxtype}
                  name={`${catKey}_${num}`}
                  data-field_type="radio" 
                  data-original_id="radio"
                  checked="checked"
                />
                {style === "tick_box" && <span className="checkmark"></span>}
                {style === "image_swatch" ? (
                  <span className="radio-image-swatch-cont">
                    {swatchEnableName === "on" && <>{allLabel}</>}
                    <label
                      className="radio-label"
                      htmlFor={`${name}_all`}
                      title="All"
                      data-value="all"
                    >
                      <i
                        style={{
                          backgroundImage: `url(${allImage})`,
                          backgroundSize: "cover",
                          backgroundRepeat: "no-repeat",
                          backgroundPosition: "center",
                        }}
                      ></i>
                    </label>
                  </span>
                ) : (
                  <label className="radio-label" htmlFor={`${catKey}_all_${num}`} title="All" data-value="all">
                    <i></i>
                    {allLabel}
                  </label>
                )}
              </span>
            )}

            {/* Radio/checkbox options */}
            {options.map((opt, idx) => {
              if (opt.type === "optgroup_start") {
                return (
                  <div key={`group-${idx}`} className="post_obj_sub_cat">
                    <label className="post_obj_sub_cat_name">{opt.label}</label>
                    <div className="post_obj_sub_cat_options">
                      {/* nested options will be rendered inside */}
                    </div>
                  </div>
                );
              }

              if (opt.type === "optgroup_end") return null;
              return (
                <span
                  key={opt.value}
                  className={`et_pb_contact_field_radio ${opt.collapsible_class || ""}`}
                  data_prevent_collapse={catSubCollapsiblePrevent || ""}
                  data_cat_id={opt.cat_id || ""}
                  data_parent_cat_id={opt.parent_cat_id || ""}
                  style={parseStyleString(opt.cat_indent, subCatIndent)}
                >
                  <input
                    {...opt.input_indent}
                    {...opt.data_parent}
                    type={radioStyle}
                    id={opt.id}
                    className="divi-acf input"
                    data-filtertype={checkboxtype}
                    name={`${catKey}_${num}`}
                    data-name={catKey}
                    value={opt.value}
                    checked={multiple ? (value || []).includes(opt.value) : value === opt.value}
                    data-required_mark="required" 
                    data-field_type="radio" 
                    data-original_id="radio"
                  />
                  {style === "tick_box" && <span className="checkmark"></span>}
                  {style === "image_swatch" ? (
                    <span className="radio-image-swatch-cont">
                    {swatchEnableName === "on" && <>{opt.name}</>}
                      <label
                        className="radio-label"
                        htmlFor={opt.id}
                        title={opt.name}
                        data-value={opt.value}
                      >
                        <i
                          style={{
                            backgroundImage: `url(${opt.image})`,
                            backgroundSize: "cover",
                            backgroundRepeat: "no-repeat",
                            backgroundPosition: "center",
                          }}
                        ></i> 
                      </label>
                    </span>
                  ) : (
                    <label className="radio-label" htmlFor={opt.id} title={opt.name} data-value={opt.value}>
                      <i></i>
                      {opt.prefix || ""}
                      {opt.name}
                    </label>
                  )}
                </span>
              );
            })}
          </div>
        </fieldset>
      </div>
    </div>
  );
};

export default RadioFilterNormal;
