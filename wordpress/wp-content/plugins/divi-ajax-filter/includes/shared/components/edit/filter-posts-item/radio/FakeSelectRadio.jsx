import React, { useState } from "react";

/**
 * Complete React version of Divi Filter Radio/Checkbox Select
 */
export default function FakeSelectRadio({
  label,
  name,
  showLabel = "on",
  placeholder = "Select Option",
  options = [],
  showAll = true,
  allLabel = "All",
  multiple = false,
  diviStyle = "default",
  appearance = "normal",
  enableRadioSwatchName = "off",
  subCatCollapsible = false,
  subCatCollapsibleAll = false,
  subCatIndent = 10,
  subCatIndentPrefix = "indent", // or "prefix"
  subCatPrefixChar = "-",
}) {
  const [open, setOpen] = useState(false);
  const [selected, setSelected] = useState([]);

  const toggleOption = (val) => {
    if (multiple) {
      setSelected((prev) =>
        prev.includes(val)
          ? prev.filter((v) => v !== val)
          : [...prev, val]
      );
    } else {
      setSelected([val]);
      setOpen(false);
    }
  };

  /** Recursively render options (including subcats and groups) */
  const renderOptions = (opts, depth = 0) => {
    return opts.map((opt, idx) => {
      // Optgroup start/end blocks
      if (opt.type === "optgroup_start") {
        return (
          <div key={`group-${idx}`} className="post_obj_sub_cat">
            <label className="post_obj_sub_cat_name">{opt.label}</label>
            <div className="post_obj_sub_cat_options">
              {renderOptions(opt.children || [], depth + 1)}
            </div>
          </div>
        );
      }

      // Normal option rendering
      const hasChildren = opt.children && opt.children.length > 0;
      const indentStyle =
        subCatIndentPrefix === "indent"
          ? { paddingLeft: `${depth * subCatIndent}px` }
          : {};
      const prefix =
        subCatIndentPrefix === "prefix"
          ? subCatPrefixChar.repeat(depth)
          : "";

      return (
        <div
          key={opt.id || idx}
          className={`et_pb_contact_field_radio ${
            hasChildren ? "is-collapsible" : ""
          }`}
          style={indentStyle}
          data-parent_cat_id={opt.parentCatId || ""}
          data_cat_id={opt.catId || ""}
          data-type={hasChildren ? "has-child" : ""}
        >
          {/* Input */}
          <input
            type={multiple ? "checkbox" : "radio"}
            id={opt.id || `${name}_${idx}`}
            name={name}
            value={opt.value}
            checked={selected.includes(opt.value)}
            className="divi-acf input"
            data-filtertype="radio"
            data-name={name}
            data-required_mark="required"
            data-field_type={multiple ? "checkbox" : "radio"}
          />

          {/* Label / Swatch / Tick style */}
          {opt.style === "image_swatch" ? (
            <span className="radio-image-swatch-cont">
              {enableRadioSwatchName === "on" && opt.name}
              <label
                className="radio-label"
                htmlFor={opt.id || `${name}_${idx}`}
                title={opt.name}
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
            <label
              className="radio-label"
              htmlFor={opt.id || `${name}_${idx}`}
              title={opt.name}
            >
              <i></i>
              {prefix} {opt.name}
            </label>
          )}

          {/* Recursive child categories */}
          {hasChildren && (
            <div className="sub-cat-container">
              {subCatCollapsible ? (
                <details open={subCatCollapsibleAll}>
                  <summary>{opt.name}</summary>
                  {renderOptions(opt.children, depth + 1)}
                </details>
              ) : (
                renderOptions(opt.children, depth + 1)
              )}
            </div>
          )}
        </div>
      );
    });
  };

  return (
    <div className="et_pb_contact_field" data-type="radio" data-filtertype="radio">
      <div
        className={`et_pb_contact_field_options_wrapper check_radio_select radio-choice-${diviStyle} divi-radio-${appearance}`}
      >
        {showLabel === "on" && (
          <span className="et_pb_contact_field_options_title">{label}</span>
        )}

        <div className="et_pb_checkbox_select_wrapper">
          {/* Clickable select field */}
          <span
            className="et_pb_contact_select"
            onClick={() => setOpen((o) => !o)}
          >
            {selected.length > 0
              ? options.find((o) => o.value === selected[0])?.name
              : placeholder}
          </span>

          {/* Dropdown list */}
          {open && (
            <div className="et_pb_contact_field_options_list divi-filter-item">
              {showAll && (
                <label className="radio-option">
                  <input
                    type={multiple ? "checkbox" : "radio"}
                    value=""
                    checked={selected.length === 0}
                  />
                  {allLabel}
                </label>
              )}
              {renderOptions(options)}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}