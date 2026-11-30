export default function phpToMomentFormat(phpFormat) {
  const mapping = {
    Y: 'YYYY',
    y: 'YY',
    m: 'MM',
    n: 'M',
    F: 'MMMM',
    M: 'MMM',
    d: 'DD',
    j: 'D',
    D: 'ddd',
    l: 'dddd',
    H: 'HH',
    G: 'H',
    h: 'hh',
    g: 'h',
    i: 'mm',
    s: 'ss',
    A: 'A',
    a: 'a',
    O: 'ZZ',
    T: 'z',
  };

  return phpFormat.replace(
    /[YymnFdjlDHisAaOT]/g,
    (match) => mapping[match] || match
  );
}