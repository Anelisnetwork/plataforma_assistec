import React from "react";
import RadioFilterNormal from "./RadioFilterNormal";
import RadioSelect from "./RadioSelect";
import FakeSelectRadio from "./FakeSelectRadio";

const RadioFilter = ({
  collapsibleCategories,
  disableParentFilter,
  subCatEnableAll,
  catDisplay,
  catParentTerm,
  disableHierarchical,
  subCatIdentification,
  subCatPrefix,
  subCatIndent,
  placeholder,
  filterName,
  type,
  acfName,
  labelCss,
  swatches,
  showLabel,
  appearance,
  label,
  radioSelectType,
  name,
  options = [],
  value,
  multiple = false,
  onChange,
  showAll,
  allLabel,
  allImage,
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

  if (appearance === "select") {
    if (radioSelectType === "fake") { 
      return <FakeSelectRadio
          label={label}
          name={name}
          showLabel={showLabel}
          placeholder={placeholder}
          options={options}
          showAll={showAll}
          allLabel={allLabel}
          multiple={multiple}
          diviStyle={diviStyle}
          appearance={appearance}
          enableRadioSwatchName={swatchEnableName}
          subCatCollapsible={collapsibleCategories}
          subCatCollapsibleAll={subCatEnableAll}
          subCatIndent={subCatIdentification}
          subCatIndentPrefix={subCatPrefix}
          subCatPrefixChar={"-"}
        />
    } else {
      return <RadioSelect
          num={num}
          catKey={catKey}
          filterName={filterName}
          showEmptyOptions={showEmptyOptions}
          attrfilterCount={attrfilterCount}
          type={type}
          acfName={acfName}
          radioSelectType={radioSelectType}
          labelCss={labelCss}
          label={label}
          showLabel={showLabel}
          name={name}
          placeholder={placeholder}
          options={options}
          value={typeof value === "string" ? value : ""}
        />
    }
  } else {
  return <RadioFilterNormal
      subCatPrefix={subCatPrefix}
      catSubCollapsiblePrevent={disableParentFilter}
      subCatIndent={subCatIndent}
      swatches={swatches}
      label={label}
      showLabel={showLabel}
      name={name}
      options={options}
      value={value}
      multiple={multiple}
      style={appearance}
      showAll={showAll}
      allLabel={allLabel}
      allImage={allImage}
      onChange={onChange}
      diviStyle={diviStyle}
      radioStyle={radioStyle}
      showEmptyOptions={showEmptyOptions}
      filterLimitClass={filterLimitClass}
      filterLimitHeight={filterLimitHeight}
      maxHeight={maxHeight}
      catKey={catKey}
      attrfilterCount={attrfilterCount}
      catParentData={catParentData}
      hideAll={hideAll}
      displayCurrentTermsOnly={displayCurrentTermsOnly}
      num={num}
      swatchEnableName={swatchEnableName}
    />
}
};

export default RadioFilter;
