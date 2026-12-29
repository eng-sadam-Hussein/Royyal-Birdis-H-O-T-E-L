// Address of the project, CSRF secret and login state are printed by PHP in <body>.
const { base, csrf, user, sessionLimit } = document.body.dataset;

export const page = { base, loggedIn: user === '1', sessionLimit: Number(sessionLimit) };

/** Call the PHP api and always return an object with "ok". */
export async function callApi(path, body) {
  try {
    const response = await fetch(base + 'api/' + path, {
      method: body ? 'POST' : 'GET',
      headers: { Accept: 'application/json', 'X-CSRF-Token': csrf },
      body: body && new URLSearchParams(body),
    });
    const data = await response.json();
    if (response.status === 401) location.href = base + 'login.php?' + (data.expired ? 'expired=1' : 'required=1');
    return data;
  } catch {
    return { ok: false, message: 'No connection to the hotel server. Please try again.' };
  }
}
