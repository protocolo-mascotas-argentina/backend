function csrfToken() {
    return (
        document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute("content") || ""
    );
}

async function request(url, options = {}) {
    const resp = await fetch(url, {
        credentials: "include",
        headers: {
            Accept: "application/json",
            "X-Requested-With": "XMLHttpRequest",
            "X-CSRF-TOKEN": csrfToken(),
            ...(options.headers || {}),
        },
        ...options,
    });
    return resp;
}

export async function lookup(mmn) {
    const resp = await request(
        `/api/seguimiento/lookup/${encodeURIComponent(mmn)}`,
    );
    if (!resp.ok) {
        throw new Error(resp.status === 404 ? "no_encontrado" : "error_red");
    }
    return resp.json();
}

export async function fetchUpdates(mmns, since) {
    const params = new URLSearchParams();
    params.set("pets", mmns.join(","));
    if (since) {
        params.set("since", since);
    }
    const resp = await request(`/api/seguimiento/updates?${params.toString()}`);
    if (!resp.ok) {
        throw new Error("updates_failed");
    }
    return resp.json();
}

export async function fetchVersion() {
    const resp = await request("/api/seguimiento/version");
    if (!resp.ok) {
        throw new Error("version_failed");
    }
    return resp.json();
}

export async function sendHeartbeat(payload) {
    const resp = await request("/api/seguimiento/client/heartbeat", {
        method: "POST",
        headers: {
            "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
    });

    if (!resp.ok) {
        throw new Error("heartbeat_failed");
    }

    return resp.json();
}
