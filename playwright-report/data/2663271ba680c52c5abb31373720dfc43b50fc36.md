# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: guestbook.spec.js >> T05 - SQL injection does not bypass search
- Location: tests\guestbook.spec.js:188:1

# Error details

```
Error: expect(locator).toHaveCount(expected) failed

Locator:  locator('article')
Expected: 0
Received: 3
Timeout:  5000ms

Call log:
  - Expect "toHaveCount" locator('article') with timeout 5000ms
  - waiting for locator('article')
    14 × locator resolved to 3 elements
       - unexpected value "3"

```

# Page snapshot

```yaml
- generic [active] [ref=f3e1]:
  - heading "Guestbook" [level=1] [ref=f3e2]
  - paragraph [ref=f3e3]: Welcome, pw_test!
  - button "Log out" [ref=f3e5]
  - heading "Post a message" [level=2] [ref=f3e6]
  - alert
  - generic [ref=f3e7]:
    - text: "Your message:"
    - textbox "Your message:" [ref=f3e8]
    - button "Post message" [ref=f3e9]
  - heading "Messages" [level=2] [ref=f3e10]
  - generic [ref=f3e11]:
    - text: "Search messages:"
    - textbox "Search messages:" [ref=f3e12]: unlikely_1795709785166' OR 1=1 --
    - button "Search" [ref=f3e13]
    - link "Clear search" [ref=f3e14] [cursor=pointer]:
      - /url: index.php
  - paragraph [ref=f3e15]: "Results for: unlikely_1795709785166' OR 1=1 --"
  - article [ref=f3e16]:
    - heading "pw_test" [level=3] [ref=f3e17]
    - paragraph [ref=f3e18]: SQL control 1795709784925
    - text: 2026-11-26 16:16:25 UTC
    - separator [ref=f3e19]
  - article [ref=f3e20]:
    - heading "pw_test" [level=3] [ref=f3e21]
    - paragraph [ref=f3e22]: Test message 1795709776547
    - text: 2026-11-26 16:16:16 UTC
    - separator [ref=f3e23]
  - article [ref=f3e24]:
    - heading "test1" [level=3] [ref=f3e25]
    - paragraph [ref=f3e26]: bababooey
    - text: 2026-11-26 15:41:53 UTC
    - separator [ref=f3e27]
  - heading "Custom greeting (for DOM XSS)" [level=2] [ref=f3e28]
  - paragraph
```

# Test source

```ts
  110 |     await page.locator('#search').fill(message);
  111 |     await page.getByText('Search', { exact: true }).click();
  112 | 
  113 |     await expect(page.locator('article')).toHaveCount(1);
  114 |     await expect(page.locator('article')).toContainText(message);
  115 | });
  116 | 
  117 | // T03: Blank messages
  118 | test('T03 - Blank message is rejected', async ({ page }) => {
  119 |     await login(page);
  120 | 
  121 |     await page.locator('#body').fill('   ');
  122 |     await page.getByText('Post message', { exact: true }).click();
  123 | 
  124 |     await expect(page.getByRole('alert'))
  125 |         .toHaveText('Enter a message between 1 and 1000 bytes.');
  126 | });
  127 | 
  128 | // T03: Oversized messages
  129 | test('T03 - Oversized message is rejected', async ({ page }) => {
  130 |     await login(page);
  131 | 
  132 |     // Remove the browser limit to test PHP validation.
  133 |     await page.locator('#body').evaluate(field => {
  134 |         field.removeAttribute('maxlength');
  135 |     });
  136 | 
  137 |     await page.locator('#body').fill('A'.repeat(1001));
  138 |     await page.getByText('Post message', { exact: true }).click();
  139 | 
  140 |     await expect(page.getByRole('alert'))
  141 |         .toHaveText('Enter a message between 1 and 1000 bytes.');
  142 | });
  143 | 
  144 | // T04: Normal users cannot access admin
  145 | test('T04 - Normal user is denied admin access', async ({ page }) => {
  146 |     await login(page);
  147 | 
  148 |     const response = await page.goto(baseURL + '/admin.php');
  149 | 
  150 |     expect(response.status()).toBe(403);
  151 | 
  152 |     await expect(page.locator('body'))
  153 |         .toContainText('Access denied.');
  154 | });
  155 | 
  156 | // T04: Administrator deletion
  157 | test('T04 - Administrator can delete a message', async ({ page }) => {
  158 |     await login(page, 'admin_test', 'admintester');
  159 | 
  160 |     const message = 'Delete test ' + Date.now();
  161 | 
  162 |     await page.locator('#body').fill(message);
  163 |     await page.getByText('Post message', { exact: true }).click();
  164 | 
  165 |     await expect(page.locator('article'))
  166 |         .toContainText([message]);
  167 | 
  168 |     await page.goto(baseURL + '/admin.php');
  169 | 
  170 |     // Select only the article containing this test message.
  171 |     const article = page.locator('article').filter({
  172 |         hasText: message
  173 |     });
  174 | 
  175 |     await expect(article).toHaveCount(1);
  176 |     await article.getByText('Delete message', { exact: true }).click();
  177 | 
  178 |     await expect(article).toHaveCount(0);
  179 | 
  180 |     await page.goto(baseURL + '/index.php');
  181 | 
  182 |     await expect(page.locator('article').filter({
  183 |         hasText: message
  184 |     })).toHaveCount(0);
  185 | });
  186 | 
  187 | // T05: SQL injection
  188 | test('T05 - SQL injection does not bypass search', async ({ page }) => {
  189 |     await login(page);
  190 | 
  191 |     const message = 'SQL control ' + Date.now();
  192 | 
  193 |     await page.locator('#body').fill(message);
  194 |     await page.getByText('Post message', { exact: true }).click();
  195 | 
  196 |     await expect(page.locator('article'))
  197 |         .toContainText([message]);
  198 | 
  199 |     const attack = "unlikely_" + Date.now() + "' OR 1=1 -- ";
  200 | 
  201 |     await page.locator('#search').fill(attack);
  202 |     await page.getByText('Search', { exact: true }).click();
  203 | 
  204 |     // Confirm the page loaded, but the search returned no messages.
  205 |     await expect(page.getByRole('heading', {
  206 |         name: 'Messages',
  207 |         exact: true
  208 |     })).toBeVisible();
  209 | 
> 210 |     await expect(page.locator('article')).toHaveCount(0);
      |                                           ^ Error: expect(locator).toHaveCount(expected) failed
  211 | });
  212 | 
  213 | // T05: Stored XSS
  214 | test('T05 - Stored XSS appears as text', async ({ page }) => {
  215 |     await login(page);
  216 | 
  217 |     const attack =
  218 |         '<img src=x onerror="window.xssExecuted=true">' +
  219 |         Date.now();
  220 | 
  221 |     await page.locator('#body').fill(attack);
  222 |     await page.getByText('Post message', { exact: true }).click();
  223 | 
  224 |     await page.reload();
  225 | 
  226 |     const article = page.locator('article').filter({
  227 |         hasText: attack
  228 |     });
  229 | 
  230 |     await expect(article).toHaveCount(1);
  231 | 
  232 |     // The HTML must be text, not an actual image element.
  233 |     await expect(article.locator('img')).toHaveCount(0);
  234 | 
  235 |     // If the attack ran, this variable would be true.
  236 |     const executed = await page.evaluate(() => {
  237 |         return window.xssExecuted === true;
  238 |     });
  239 | 
  240 |     expect(executed).toBe(false);
  241 | });
  242 | 
  243 | // T05: Reflected XSS
  244 | test('T05 - Reflected XSS appears as text', async ({ page }) => {
  245 |     await login(page);
  246 | 
  247 |     const attack = '<img src=x onerror="window.xssExecuted=true">';
  248 | 
  249 |     await page.locator('#search').fill(attack);
  250 |     await page.getByText('Search', { exact: true }).click();
  251 | 
  252 |     const results = page.locator('p').filter({
  253 |         hasText: 'Results for:'
  254 |     });
  255 | 
  256 |     await expect(results).toContainText(attack);
  257 |     await expect(results.locator('img')).toHaveCount(0);
  258 | 
  259 |     const executed = await page.evaluate(() => {
  260 |         return window.xssExecuted === true;
  261 |     });
  262 | 
  263 |     expect(executed).toBe(false);
  264 | });
  265 | 
  266 | // T05: DOM XSS
  267 | test('T05 - DOM XSS appears as text', async ({ page }) => {
  268 |     await login(page);
  269 | 
  270 |     const attack = '<img src=x onerror="window.xssExecuted=true">';
  271 | 
  272 |     await page.goto(
  273 |         baseURL + '/index.php#' + encodeURIComponent(attack)
  274 |     );
  275 | 
  276 |     // Run the greeting script with the fragment present.
  277 |     await page.reload();
  278 | 
  279 |     await expect(page.locator('#greeting')).toHaveText(attack);
  280 |     await expect(page.locator('#greeting img')).toHaveCount(0);
  281 | 
  282 |     const executed = await page.evaluate(() => {
  283 |         return window.xssExecuted === true;
  284 |     });
  285 | 
  286 |     expect(executed).toBe(false);
  287 | });
  288 | 
  289 | 
```