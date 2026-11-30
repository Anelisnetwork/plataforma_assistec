export const loadCSS = (href) => {
    // Check if the CSS file is already included
    if (document.querySelector(`link[href="${href}"]`)) {
        //console.log(`CSS already loaded: ${href}`);
        return Promise.resolve('CSS already loaded');
    }
    return new Promise((resolve, reject) => {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.type = 'text/css';
        link.href = href;

        link.onload = () => resolve('CSS Loaded');
        link.onerror = (error) => reject(error);

        document.head.appendChild(link);
    });
};

export const removeCSS = (href) => {
  
  const link = document.querySelector(`link[href="${href}"]`);
  if (link) {
    document.head.removeChild(link);
    //console.log(`CSS removed: ${href}`);
    return true; // Indicate successful removal
  }
  //console.log(`CSS not found: ${href}`);
  return false; // Indicate no element found
};

export const loadScript = (src) => {
  // Check if the script is already included
  if (document.querySelector(`script[src="${src}"]`)) {
    //console.log(`Script already loaded: ${src}`);
    return Promise.resolve('Script already loaded');
  }

  return new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = src;
    script.type = 'text/javascript';

    script.onload = () => resolve('Script Loaded');
    script.onerror = (error) => reject(error);

    document.body.appendChild(script);
  });
};

export const removeScript = (src) => {
  const script = document.querySelector(`script[src="${src}"]`);
  if (script) {
    document.body.removeChild(script);
    //console.log(`Script removed: ${src}`);
    return true; // Indicate successful removal
  }
  //console.log(`Script not found: ${src}`);
  return false; // Indicate no element found
};
