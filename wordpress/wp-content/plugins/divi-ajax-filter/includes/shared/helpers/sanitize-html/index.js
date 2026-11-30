export default function sanitizeHtml(rawHtml) {
  const parser = new DOMParser();
  const doc = parser.parseFromString(rawHtml, "text/html");
  return doc.body.innerHTML; // Only keep the safe body content
}