/* Displays Task 7's server-side flag only after Tasks 1–6 are complete
 * and the expected intentionally weak CSP is detected by the server. */
window.addEventListener('load', function () {
  fetch('lab_csp_check.php', { cache: 'no-store', credentials: 'same-origin' })
    .then(function (response) { return response.json(); })
    .then(function (data) {
      if (!data || !data.ok || !data.flag) return;
      var result = document.createElement('p');
      result.id = 'task7-result';
      result.textContent = 'Task 7 verification flag: ' + data.flag;
      document.body.appendChild(result);
    })
    .catch(function () {});
});
