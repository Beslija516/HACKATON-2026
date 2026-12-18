// All calls to the backend go through here: api('/contractors')
export async function api(path, options = {}) {
    const response = await fetch(`api${path}`, options);
    const data = await response.json();
    if (!response.ok) throw Object.assign(new Error(data.error), { status: response.status });
    return data;
}
