import React, { useState, useEffect } from "react";

export default function ProductRatingFilter({
  label = "Product Rating",
  showLabel,
  labelCss = "",
  num = 0,
  queryVar = "",
  radioSelect = "radio", // can be 'radio' or 'checkbox'
  terms = [0, 1, 2, 3, 4, 5],
  excludeOptions = [],
  includeOptions = [],
  swatches
}) {
  const [selected, setSelected] = useState(queryVar || "");

  const filteredTerms = terms.filter(
    (term) =>
      !excludeOptions.includes(term) &&
      (includeOptions.length === 0 || includeOptions.includes(term))
  );

  return (
    <div
      className="et_pb_contact_field divi-swatch divi-swatch-full"
      data-type="radio"
      data-filtertype="radio"
    >
      <fieldset className="et_pb_contact_field_options_wrapper">
        {showLabel == "on" && (
        <legend className={`et_pb_contact_field_options_title ${labelCss}`}>
          {label}
        </legend>
        )}
        <div
          className="et_pb_contact_field_options_list divi-filter-item divi-checkboxsingle"
          data-filter-count={filteredTerms.length}
          data-show-empty="true"
          data-filter-option="product_rating"
          data-filter-name="product_rating"
        >
          <span className="et_pb_contact_field_radio remove_filter">
              <input
                type={radioSelect}
                id={`product_rating_all_${num}`}
                className="divi-acf input"
                data-filtertype="divi-checkboxsingle"
                value=""
                name="product_rating"
                checked={selected === ""}
              />
              <label
                className="radio-label"
                data-value="all"
                title="All"
                htmlFor={`product_rating_all_${num}`}
              >
                <i></i>Remove Filter
              </label>
            </span>
          {filteredTerms.map((term) => (
            <span key={term} className="et_pb_contact_field_radio">
              <input
                type={radioSelect}
                id={`product_rating_${term}_${num}`}
                className="divi-acf input"
                data-filtertype="divi-checkboxsingle"
                value={term}
                name="product_rating"
                checked={selected === term}
              />
              <label
                className="radio-label"
                data-value={term}
                title={term}
                htmlFor={`product_rating_${term}_${num}`}
              >
                <div className="star-rating" role="img">
                  <span style={{ width: `${term * 20}%` }}></span>
                </div>
                <span className="visually-hidden">product_rating</span>
              </label>
            </span>
          ))}
        </div>
      </fieldset>
    </div>
  );
}
