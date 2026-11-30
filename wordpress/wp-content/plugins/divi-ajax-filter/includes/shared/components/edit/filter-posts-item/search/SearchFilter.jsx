import React, { useState, useEffect, useRef } from "react";
const SearchFilter = ({
  showLabel,
  num,
  isNumberInput = false,
  customLabel = "",
  searchPlaceholder = "Search…",
  typingDelay = 300,
  initialValue = "",
}) => {
  // input type: "text" or "number"
  const textSearchType = isNumberInput == 'on' ? "number" : "text";

  
  // state for search input
  const [searchValue, setSearchValue] = useState(initialValue);
  const typingTimer = useRef(null);
  const isSearching = useRef(false);
  // call filter input function
  const handleFilterInput = (val) => {
    isSearching.current = true;
    onChange?.(val);
    isSearching.current = false;
  };

  // handle typing delay (keyup-like)
  useEffect(() => {
    clearTimeout(typingTimer.current);
    if (searchValue !== "") {
      typingTimer.current = setTimeout(() => {
        if (!isSearching.current) {
          handleFilterInput(searchValue);
        }
      }, typingDelay);
    }
    return () => clearTimeout(typingTimer.current);
  }, [searchValue, typingDelay]);

  return (
    <div className="et_pb_contact">
      <fieldset>
        <legend className="et_pb_contact_field_options_title">
          {showLabel === "on" && (
            <label htmlFor={`s_${num}`}>{customLabel}</label>
          )}
        </legend>

        <p
          className="et_pb_contact_field"
          data-type="input"
          data-filtertype="input"
          style={{ paddingLeft: 0, display: "flex" }}
        >
          <input
            id={`s_${num}`}
            className="divi-acf divi-filter-item"
            data-filter-option="s"
            data-filtertype="textsearch"
            data-searchdelay={typingDelay}
            type={textSearchType}
            name="s"
            data-name="s"
            placeholder={searchPlaceholder}
            value={searchValue}
            onChange={(e) => setSearchValue(e.target.value)}
            onBlur={() => {
              clearTimeout(typingTimer.current);
              if (!isSearching.current) {
                handleFilterInput(searchValue);
              }
            }}
            onKeyDown={(e) => {
              if (e.key === "Enter") {
                e.preventDefault();
                clearTimeout(typingTimer.current);
                if (!isSearching.current) {
                  handleFilterInput(searchValue);
                }
              }
            }}
            style={{ width: "100%" }}
          />
        </p>
      </fieldset>
    </div>
  );
};

export default SearchFilter;
