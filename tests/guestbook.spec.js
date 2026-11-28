const { test, expect } = require('@playwright/test');

const baseURL = 'http://127.0.0.1:8000';

// Log in as a normal user unless other credentials are provided.
async function login(
    page,
    username = 'pw_test',
    password = 'TestOnly!2026'
) {
    await page.goto(baseURL + '/login.php');

    await page.locator('#username').fill(username);
    await page.locator('#password').fill(password);
    await page.getByRole('button', { name: 'Log in', exact: true }).click();

    await expect(page).toHaveURL(baseURL + '/index.php');
}

// Submit registration details.
async function register(page, username, password) {
    await page.goto(baseURL + '/register.php');

    // Disable browser validation so PHP checks the input.
    await page.locator('form').evaluate(form => {
        form.noValidate = true;
    });

    await page.locator('#username').fill(username);
    await page.locator('#password').fill(password);
    await page.getByText('Register', { exact: true }).click();
}

// T01: Registration
test('T01 - Registration checks', async ({ page }) => {
    // A different username is generated each time.
    const username = 'reg_' + Date.now();

    await register(page, username, 'TestOnly!2026');

    await expect(page.getByRole('status'))
        .toHaveText('Account created. You can now log in.');

    // Register the same username again.
    await register(page, username, 'TestOnly!2026');

    await expect(page.getByRole('status'))
        .toHaveText('That username is already taken.');

    // Submit an invalid username.
    await register(page, 'bad!', 'TestOnly!2026');

    await expect(page.getByRole('status'))
        .toHaveText(
            'Username must contain 3–30 letters, numbers or underscores.'
        );

    // Submit a short password.
    await register(page, username, 'short');

    await expect(page.getByRole('status'))
        .toHaveText('Password must contain between 8 and 72 bytes.');
});

// T02: Protected pages require login
test('T02 - Logged-out visitor is redirected', async ({ page }) => {
    await page.goto(baseURL + '/index.php');

    await expect(page).toHaveURL(baseURL + '/login.php');
});

// T02: Incorrect password
test('T02 - Incorrect password is rejected', async ({ page }) => {
    await page.goto(baseURL + '/login.php');

    await page.locator('#username').fill('pw_test');
    await page.locator('#password').fill('WrongPassword!');
    await page.getByRole('button', { name: 'Log in', exact: true }).click();

    await expect(page.getByRole('alert'))
        .toHaveText('Invalid username or password.');
});

// T02: Successful login and logout
test('T02 - User can log in and log out', async ({ page }) => {
    await login(page);

    await page.getByText('Log out', { exact: true }).click();

    await expect(page).toHaveURL(baseURL + '/login.php');

    // Check that logout ended access.
    await page.goto(baseURL + '/index.php');

    await expect(page).toHaveURL(baseURL + '/login.php');
});

// T03: Posting and searching
test('T03 - User can post and search', async ({ page }) => {
    await login(page);

    const message = 'Test message ' + Date.now();

    await page.locator('#body').fill(message);
    await page.getByText('Post message', { exact: true }).click();

    await expect(page.locator('article'))
        .toContainText([message]);

    await page.locator('#search').fill(message);
    await page.getByText('Search', { exact: true }).click();

    await expect(page.locator('article')).toHaveCount(1);
    await expect(page.locator('article')).toContainText(message);
});

// T03: Blank messages
test('T03 - Blank message is rejected', async ({ page }) => {
    await login(page);

    await page.locator('#body').fill('   ');
    await page.getByText('Post message', { exact: true }).click();

    await expect(page.getByRole('alert'))
        .toHaveText('Enter a message between 1 and 1000 bytes.');
});

// T03: Oversized messages
test('T03 - Oversized message is rejected', async ({ page }) => {
    await login(page);

    // Remove the browser limit to test PHP validation.
    await page.locator('#body').evaluate(field => {
        field.removeAttribute('maxlength');
    });

    await page.locator('#body').fill('A'.repeat(1001));
    await page.getByText('Post message', { exact: true }).click();

    await expect(page.getByRole('alert'))
        .toHaveText('Enter a message between 1 and 1000 bytes.');
});

// T04: Normal users cannot access admin
test('T04 - Normal user is denied admin access', async ({ page }) => {
    await login(page);

    const response = await page.goto(baseURL + '/admin.php');

    expect(response.status()).toBe(403);

    await expect(page.locator('body'))
        .toContainText('Access denied.');
});

// T04: Administrator deletion
test('T04 - Administrator can delete a message', async ({ page }) => {
    await login(page, 'admin_test', 'admintester');

    const message = 'Delete test ' + Date.now();

    await page.locator('#body').fill(message);
    await page.getByText('Post message', { exact: true }).click();

    await expect(page.locator('article'))
        .toContainText([message]);

    await page.goto(baseURL + '/admin.php');

    // Select only the article containing this test message.
    const article = page.locator('article').filter({
        hasText: message
    });

    await expect(article).toHaveCount(1);
    await article.getByText('Delete message', { exact: true }).click();

    await expect(article).toHaveCount(0);

    await page.goto(baseURL + '/index.php');

    await expect(page.locator('article').filter({
        hasText: message
    })).toHaveCount(0);
});

// T05: SQL injection
test('T05 - SQL injection does not bypass search', async ({ page }) => {
    await login(page);

    const message = 'SQL control ' + Date.now();

    await page.locator('#body').fill(message);
    await page.getByText('Post message', { exact: true }).click();

    await expect(page.locator('article'))
        .toContainText([message]);

    const attack = "unlikely_" + Date.now() + "' OR 1=1 -- ";

    await page.locator('#search').fill(attack);
    await page.getByText('Search', { exact: true }).click();

    // Confirm the page loaded, but the search returned no messages.
    await expect(page.getByRole('heading', {
        name: 'Messages',
        exact: true
    })).toBeVisible();

    await expect(page.locator('article')).toHaveCount(0);
});

// T05: Stored XSS
test('T05 - Stored XSS appears as text', async ({ page }) => {
    await login(page);

    const attack =
        '<img src=x onerror="window.xssExecuted=true">' +
        Date.now();

    await page.locator('#body').fill(attack);
    await page.getByText('Post message', { exact: true }).click();

    await page.reload();

    const article = page.locator('article').filter({
        hasText: attack
    });

    await expect(article).toHaveCount(1);

    // The HTML must be text, not an actual image element.
    await expect(article.locator('img')).toHaveCount(0);

    // If the attack ran, this variable would be true.
    const executed = await page.evaluate(() => {
        return window.xssExecuted === true;
    });

    expect(executed).toBe(false);
});

// T05: Reflected XSS
test('T05 - Reflected XSS appears as text', async ({ page }) => {
    await login(page);

    const attack = '<img src=x onerror="window.xssExecuted=true">';

    await page.locator('#search').fill(attack);
    await page.getByText('Search', { exact: true }).click();

    const results = page.locator('p').filter({
        hasText: 'Results for:'
    });

    await expect(results).toContainText(attack);
    await expect(results.locator('img')).toHaveCount(0);

    const executed = await page.evaluate(() => {
        return window.xssExecuted === true;
    });

    expect(executed).toBe(false);
});

// T05: DOM XSS
test('T05 - DOM XSS appears as text', async ({ page }) => {
    await login(page);

    const attack = '<img src=x onerror="window.xssExecuted=true">';

    await page.goto(
        baseURL + '/index.php#' + encodeURIComponent(attack)
    );

    // Run the greeting script with the fragment present.
    await page.reload();

    await expect(page.locator('#greeting')).toHaveText(attack);
    await expect(page.locator('#greeting img')).toHaveCount(0);

    const executed = await page.evaluate(() => {
        return window.xssExecuted === true;
    });

    expect(executed).toBe(false);
});

