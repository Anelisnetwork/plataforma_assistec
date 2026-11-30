import {AjaxFilterStorage, siteApiUrl} from "../index";

function fetchStaticDefaults(ajaxFilterDataFetcher){
    for(const fetcherData of Object.values(ajaxFilterDataFetcher)){
        if(!fetcherData.isFetched){
            const cacheStorage = new AjaxFilterStorage(`ajax-filter-${fetcherData.route}`);
            const cachedData = cacheStorage.getData();
            if(cachedData){
                fetcherData.setData(cachedData);
                fetcherData.setIsFetched(true);
            }
            else{
                const url = siteApiUrl(`divi-ajax-filter/v1/${fetcherData.route}`,fetcherData.postParams);
                // Include credentials to send cookies for authentication
                fetch(url, { 
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
                    }
                })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        cacheStorage.setData(data);
                        fetcherData.setData(data);
                        fetcherData.setIsFetched(true);
                    })
                    .catch(error => {
                        console.error(`Error fetching ${fetcherData.name}:`, error);
                        fetcherData.setData({ error: { label: `Failed to load ${fetcherData.name}` } });
                    });
            }
        }
    }
}
export default fetchStaticDefaults;