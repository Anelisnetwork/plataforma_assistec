class AjaxFilterStorage {
    #key;
    #data;
    #ttl;
    #storage;

    constructor(key, ttl = 300) {
        if (!key) {
            throw new Error("Key is required");
        }
        this.#storage = localStorage;
        this.#ttl = ttl;
        this.#key = key;
        this.#data = this.getData()
    }

    setData(value) {
        const expiration = Date.now() + this.#ttl * 1000;
        this.#data = value;
        this.#storage.setItem(this.#key, JSON.stringify({value, expiration}));
    }

    getData() {
        if(this.#data) return this.#data;
        const existed = JSON.parse(this.#storage.getItem(this.#key));
        if(!existed || !existed.value || !existed.expiration) return null;
        if (Date.now() > existed.expiration) {
            this.removeData();
            return null;
        }
        this.#data = existed.value;
        return existed.value;
    }

    removeData() {
        this.#data = null;
        this.#storage.removeItem(this.#key);
    }
}

export default AjaxFilterStorage;