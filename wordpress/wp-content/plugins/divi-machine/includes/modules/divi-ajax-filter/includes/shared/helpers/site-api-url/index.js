export default function siteApiUrl(route, params){
    let url;

    if(window?.wpApiSettings){
        url = window.wpApiSettings.root;
    }
    else{
        url = `${window.location.origin}/wp-json/`
    }

    if(typeof route !== "undefined" && route){
        url += route;
        if(typeof params !== "undefined" && params){
            if(typeof params === "string"){
                url += `?${params}`
            }
            else if (typeof params === "object"){
                const paramsStr = new URLSearchParams(params).toString();
                if(paramsStr){
                    url += `?${paramsStr}`
                }
            }
        }
    }

    return url;
}