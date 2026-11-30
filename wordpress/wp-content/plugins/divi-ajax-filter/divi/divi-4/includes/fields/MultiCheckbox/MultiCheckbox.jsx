// External Dependencies
import React, { Component } from 'react';

class MultiCheckbox extends Component {

  static slug = 'de_multi_checkbox';

  /**
   * Handle input value change.
   *
   * @param {object} event
   */
  _onChange = (event) => {
    // Add selected value to array
    // Split current value into array
    let currentValue = this.props.value.split(',');

    let option_keys = Object.keys(this.props.fieldDefinition.options);

    // Check this.props.value contains | if so, split by | and assign to currentValue and check array items are 'on' or 'off'
    if (this.props.value.indexOf('|') !== -1) {
      currentValue = this.props.value.split('|');
      currentValue = currentValue.map((value, index) => (value === 'on' ? option_keys[index] : ''));

      // remove all duplicated values from currentValue array
      currentValue = [...new Set(currentValue)];

      // remove empty values from currentValue array
      currentValue = currentValue.filter((value) => value !== '');
    }

    // Remove any items from currentValue array that are not existing in this.props.fieldDefinition.options Object
    currentValue = currentValue.filter((value) => this.props.fieldDefinition.options[value] !== undefined);

    if (event.target.checked) {
      // Add selected value to array
      currentValue.push(event.target.value);
    } else {
      // Remove selected value from currentValue array
      currentValue = currentValue.filter((value) => value !== event.target.value);
    }

    this.props._onChange(this.props.name, currentValue.join(','));
  }

  render() {
    let currentValue = this.props.value.split(',');

    let option_keys = Object.keys(this.props.fieldDefinition.options);

    // Check this.props.value contains | if so, split by | and assign to currentValue and check array items are 'on' or 'off'
    if (this.props.value.indexOf('|') !== -1) {
      currentValue = this.props.value.split('|');
      currentValue = currentValue.map((value, index) => (value === 'on' ? option_keys[index] : ''));

      // remove all duplicated values from currentValue array
      currentValue = [...new Set(currentValue)];

      // remove empty values from currentValue array
      currentValue = currentValue.filter((value) => value !== '');
    }
    
    // Remove any items from currentValue array that are not existing in this.props.fieldDefinition.options Object
    currentValue = currentValue.filter((value) => this.props.fieldDefinition.options[value] !== undefined);

    return(
      // div element with class name et-fb-de-multi-checkboxes-wrap
      <div className="et-fb-multiple-checkboxes-wrap">
        {Object.keys(this.props.fieldDefinition.options).map((val, index) => (
          <p className="et-fb-multiple-checkbox">
            <label htmlFor={`et-fb-multiple-checkbox-${this.props.name}-${index}`}>
              <input 
                type="checkbox" 
                id={`et-fb-multiple-checkbox-${this.props.name}-${index}`}
                name={`${this.props.name}[${index}]`}
                value={val}
                checked={currentValue.indexOf(val) !== -1}
                onChange={this._onChange}
              />
              {this.props.fieldDefinition.options[val]}
            </label>
          </p>
        ))}
      </div>
    );
  }
}

export default MultiCheckbox;
