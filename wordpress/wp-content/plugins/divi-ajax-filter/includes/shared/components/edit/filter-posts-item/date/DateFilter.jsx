import React, { useEffect, useRef } from "react";
import $ from "jquery";
import "daterangepicker";
import "daterangepicker/daterangepicker.css";
import translations from "../../../../../../divi/divi-5/server/Modules/FilterPostsItem/languages.json";

export default function DateFilter({
  label,
  showLabel,
  acfType,
  acfName,
  num = 0,
  single = true,
  format = "MM/DD/YYYY",
  placeholder = "Pick a date or date range",
  disableDates = "none",
  locale = "en-GB",
  applyLabel = "Apply",
  cancelLabel = "Cancel",
  daysOfWeek = ["Su", "Mo", "Tu", "We", "Th", "Fr", "Sa"],
  monthNames = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"],
  value = "",
  onChange,
}) {
  if (acfType !== "date_picker" && acfType !== "date_time_picker") {
    return (
      <div
        style={{
          color: "white",
          backgroundColor: "#ff2727db",
          padding: "10px",
          borderRadius: "5px",
          textAlign: "center",
          marginBottom: "10px",
        }}
      >
        Error: Filter type value is incompatible with the ACF field selected.
        Please make sure your ACF Field type is Date Picker or Date Time Picker.
      </div>
    );
  }
  const inputRef = useRef(null);
  const inputId = `${acfName}_${num}`;
  useEffect(() => {
    if (!inputRef.current) return;

    // pick translation from JSON or fallback
    const localeData = translations[locale] || translations["en-GB"];

    let options = {
      showDropdowns: true,
      singleDatePicker: single === "on",
      autoUpdateInput: false,
      autoApply: true,
      locale: {
        format: format,
        applyLabel: localeData.applyLabel || "Apply",
        cancelLabel: localeData.cancelLabel || "Cancel",
        daysOfWeek: localeData.days || ["Su","Mo","Tu","We","Th","Fr","Sa"],
        monthNames: localeData.months || [
          "Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"
        ]
      }
    };

    if (disableDates === "disable_past") {
      options.minDate = new Date();
    } else if (disableDates === "disable_future") {
      options.maxDate = new Date();
    }

    const $input = $(inputRef.current);

    $input.daterangepicker(options, (start, end) => {
      if (single=== 'on') {
        $input.val(start.format(format));
        onChange?.(start.format(format));
      } else {
        $input.val(`${start.format(format)} - ${end.format(format)}`);
        onChange?.({
          start: start.format(format),
          end: end.format(format),
        });
      }
    });
  return () => {
      $input.data("daterangepicker")?.remove();
    };
  }, [locale, single, format, disableDates, onChange]);  
  return (
    <fieldset>
      {showLabel == "on" && (
      <legend className="et_pb_contact_field_options_title">{label}</legend>
      )}
      <p
        className="et_pb_contact_field"
        data-type={acfType}
        data-filtertype="datepicker"
        style={{ display: "flex" }}
      >
        <label
          className="datepicker-label"
          title={acfName}
          htmlFor={inputId}
          data-value={value}
        >
          <span className="visually-hidden">{placeholder}</span>
        </label>

        <input
          ref={inputRef}
          type="text"
          name={inputId}
          data-name={acfName}
          id={inputId}
          className="divi-acf js-datepicker divi-filter-item"
          placeholder={placeholder}
          style={{ width: "100%" }}
          readOnly
        />
      </p>
    </fieldset>
  );
}
