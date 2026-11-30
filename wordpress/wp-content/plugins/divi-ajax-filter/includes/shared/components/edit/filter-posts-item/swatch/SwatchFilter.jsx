import React from 'react';

const SwatchFilter = ({
  productAttribute,
  label,
  showLabel,
  name,
  taxonomyType, // 'swatch' | 'button' | 'select'
  terms = [],
  value = [],
  exclude = [],
  include = [],
  showEmpty = false,
  select2 = false,
  placeholder = 'Select an option',
  num = 0,
  radioSelect = 'radio', // or 'checkbox'
}) => {
  const queryVarArr = Array.isArray(value) ? value : value.split(',');

  const handleChange = (val) => {
    
  };
  // Filter terms according to exclude/include
  const filteredTerms = terms.filter(
    (term) =>
      !exclude.includes(term.slug) &&
      (include.length === 0 || include.includes(term.slug))
  );
  // Render swatch / button / select
  if (taxonomyType !== 'swatch' || taxonomyType !== 'button') {
    const isCheckboxMulti = radioSelect === 'checkbox';
    const checkboxtype = isCheckboxMulti ? 'divi-checkboxmulti' : 'divi-checkboxsingle';

    return (
      <div className={`et_pb_contact_field divi-swatch`} data-type="radio" data-filtertype="radio">
        <fieldset className="et_pb_contact_field_options_wrapper">
          {showLabel == "on" && (
          <legend className="et_pb_contact_field_options_title">{label}</legend>
          )}
          <div className={`et_pb_contact_field_options_list divi-filter-item ${checkboxtype}`}>
              <span className="et_pb_contact_field_radio remove_filter">
                <input
                  type={radioSelect}
                  id={`${name}_all_${num}`}
                  className="divi-acf input"
                  value=""
                  name={productAttribute}
                  data-name={productAttribute}
                  checked={queryVarArr.length === 1 && queryVarArr[0] === ''}
                  onChange={() => handleChange('')}
                />
                <label htmlFor={`${name}_all_${num}`} className="radio-label" data-value="all">
                  <i></i>Remove Filter
                </label>
              </span>
            {filteredTerms.map((term) => {
              const isChecked = queryVarArr.includes(term.slug);
              const valueStyle =
              taxonomyType === 'color'
                ? {
                    background: term.meta_value || 'transparent',
                    backgroundSize: 'cover',
                    backgroundRepeat: 'no-repeat',
                    backgroundPosition: 'center',
                  }
                : {
                    backgroundImage: term.meta_value
                      ? `url(${term.meta_value})`
                      : 'none',
                    backgroundSize: 'cover',
                    backgroundRepeat: 'no-repeat',
                    backgroundPosition: 'center',
                  };

              return (
                <span className="et_pb_contact_field_radio" key={term.id}>
                  <label
                    htmlFor={`${term.term_id}_${term.slug}_${num}`}
                    className={isChecked ? 'selected' : ''}
                    data-value={term.slug}
                    title={term.name}
                  >
                  <input
                    type={radioSelect}
                    id={`${term.term_id}_${term.slug}_${num}`}
                    className="divi-acf input"
                    value={term.slug}
                    name={name}
                    checked={isChecked}
                    data-required_mark
                    onChange={() => handleChange(term.slug)}
                  />
                    <i style={valueStyle}></i>
                    <span className="visually-hidden">{term.name}</span>
                    {taxonomyType === 'button' && term.name}
                  </label>
                </span>
              );
            })}
          </div>
        </fieldset>
      </div>
    );
  } else if (taxonomyType === 'select') {
    return (
      <div className="et_pb_contact_field divi-filter-item" data-type="select" data-field_type="select" data-filtertype="select">
        <p className="et_pb_contact_field_options_title">{label}</p>
        <select
          id={`${name}_${num}`}
          className="divi-acf et_pb_contact_select"
          value={queryVarArr[0] || ''}
          onChange={(e) => handleChange(e.target.value)}
        >
          {showEmpty && <option value="">{placeholder}</option>}
          {filteredTerms.map((term) => (
            <option key={term.id} value={term.slug}>
              {term.name}
            </option>
          ))}
        </select>
      </div>
    );
  }

  return null;
};

export default SwatchFilter;
