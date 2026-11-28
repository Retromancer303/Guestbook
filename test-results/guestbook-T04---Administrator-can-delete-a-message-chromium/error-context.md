# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: guestbook.spec.js >> T04 - Administrator can delete a message
- Location: tests\guestbook.spec.js:157:1

# Error details

```
Error: expect(page).toHaveURL(expected) failed

Expected: "http://127.0.0.1:8000/index.php"
Received: "http://127.0.0.1:8000/login.php"
Timeout:  5000ms

Call log:
  - Expect "toHaveURL" with timeout 5000ms
    14 × locator resolved to <html lang="en">…</html>
       - unexpected value "http://127.0.0.1:8000/login.php"

```

```yaml
- heading "Guestbook" [level=1]
- heading "Log in" [level=2]
- alert: Invalid username or password.
- text: "Username:"
- textbox "Username:"
- text: "Password:"
- textbox "Password:"
- button "Log in"
- paragraph:
  - text: No account?
  - link "Register":
    - /url: register.php
```

# Test source

```ts
  1   | const { test, expect } = require('@playwright/test');
  2   | 
  3   | const baseURL = 'http://127.0.0.1:8000';
  4   | 
  5   | // Log in as a normal user unless other credentials are provided.
  6   | async function login(
  7   |     page,
  8   |     username = 'pw_test',
  9   |     password = 'TestOnly!2026'
  10  | ) {
  11  |     await page.goto(baseURL + '/login.php');
  12  | 
  13  |     await page.locator('#username').fill(username);
  14  |     await page.locator('#password').fill(password);
  15  |     await page.getByRole('button', { name: 'Log in', exact: true }).click();
  16  | 
> 17  |     await expect(page).toHaveURL(baseURL + '/index.php');
      |                        ^ Error: expect(page).toHaveURL(expected) failed
  18  | }
  19  | 
  20  | // Submit registration details.
  21  | async function register(page, username, password) {
  22  |     await page.goto(baseURL + '/register.php');
  23  | 
  24  |     // Disable browser validation so PHP checks the input.
  25  |     await page.locator('form').evaluate(form => {
  26  |         form.noValidate = true;
  27  |     });
  28  | 
  29  |     await page.locator('#username').fill(username);
  30  |     await page.locator('#password').fill(password);
  31  |     await page.getByText('Register', { exact: true }).click();
  32  | }
  33  | 
  34  | // T01: Registration
  35  | test('T01 - Registration checks', async ({ page }) => {
  36  |     // A different username is generated each time.
  37  |     const username = 'reg_' + Date.now();
  38  | 
  39  |     await register(page, username, 'TestOnly!2026');
  40  | 
  41  |     await expect(page.getByRole('status'))
  42  |         .toHaveText('Account created. You can now log in.');
  43  | 
  44  |     // Register the same username again.
  45  |     await register(page, username, 'TestOnly!2026');
  46  | 
  47  |     await expect(page.getByRole('status'))
  48  |         .toHaveText('That username is already taken.');
  49  | 
  50  |     // Submit an invalid username.
  51  |     await register(page, 'bad!', 'TestOnly!2026');
  52  | 
  53  |     await expect(page.getByRole('status'))
  54  |         .toHaveText(
  55  |             'Username must contain 3–30 letters, numbers or underscores.'
  56  |         );
  57  | 
  58  |     // Submit a short password.
  59  |     await register(page, username, 'short');
  60  | 
  61  |     await expect(page.getByRole('status'))
  62  |         .toHaveText('Password must contain between 8 and 72 bytes.');
  63  | });
  64  | 
  65  | // T02: Protected pages require login
  66  | test('T02 - Logged-out visitor is redirected', async ({ page }) => {
  67  |     await page.goto(baseURL + '/index.php');
  68  | 
  69  |     await expect(page).toHaveURL(baseURL + '/login.php');
  70  | });
  71  | 
  72  | // T02: Incorrect password
  73  | test('T02 - Incorrect password is rejected', async ({ page }) => {
  74  |     await page.goto(baseURL + '/login.php');
  75  | 
  76  |     await page.locator('#username').fill('pw_test');
  77  |     await page.locator('#password').fill('WrongPassword!');
  78  |     await page.getByRole('button', { name: 'Log in', exact: true }).click();
  79  | 
  80  |     await expect(page.getByRole('alert'))
  81  |         .toHaveText('Invalid username or password.');
  82  | });
  83  | 
  84  | // T02: Successful login and logout
  85  | test('T02 - User can log in and log out', async ({ page }) => {
  86  |     await login(page);
  87  | 
  88  |     await page.getByText('Log out', { exact: true }).click();
  89  | 
  90  |     await expect(page).toHaveURL(baseURL + '/login.php');
  91  | 
  92  |     // Check that logout ended access.
  93  |     await page.goto(baseURL + '/index.php');
  94  | 
  95  |     await expect(page).toHaveURL(baseURL + '/login.php');
  96  | });
  97  | 
  98  | // T03: Posting and searching
  99  | test('T03 - User can post and search', async ({ page }) => {
  100 |     await login(page);
  101 | 
  102 |     const message = 'Test message ' + Date.now();
  103 | 
  104 |     await page.locator('#body').fill(message);
  105 |     await page.getByText('Post message', { exact: true }).click();
  106 | 
  107 |     await expect(page.locator('article'))
  108 |         .toContainText([message]);
  109 | 
  110 |     await page.locator('#search').fill(message);
  111 |     await page.getByText('Search', { exact: true }).click();
  112 | 
  113 |     await expect(page.locator('article')).toHaveCount(1);
  114 |     await expect(page.locator('article')).toContainText(message);
  115 | });
  116 | 
  117 | // T03: Blank messages
```