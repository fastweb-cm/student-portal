### Design Note: Active Academic Year & Semester Filtering on Result Slips

Right now, result slip queries on both the **Student** and **Admin** panels pull strictly from the single row in `currentacademicyear` (`startyear`, `endyear`, and `termid`). That works well as a default view, though locking both panels solely to that active record creates a couple of practical friction points:

- **Students** can't check or reprint earlier semesters (like First Semester once Second Semester opens) unless an admin changes the global active term.
- **Admins** can't verify or reprint slips from past semesters or academic years without temporarily altering the live term seen by everyone on the portal.

#### Proposed Improvement

- **Default to the active period:** Keep the current term as the default selection when the page loads so daily workflows stay immediate.
- **Add optional Year & Semester filters:** Let students and admins switch to earlier academic years or semesters from available records when needed.
- **Add an `isactive` flag on `currentacademicyear`:** Mark the active term explicitly (e.g., `TINYINT(1)`) instead of relying on a single overwritten row, making active vs. historical filtering cleaner in the schema.
