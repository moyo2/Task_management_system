# TaskVibe

TaskVibe is an earlier PHP workforce-management project. This repository contains employee and administration pages, including task tracking and leave requests.

| Start here | What to look for |
| --- | --- |
| [User dashboard](user_dashboard.php) | Employee-facing navigation |
| [Assigned tasks](task.php) and [task updates](update_task.php) | How task records are presented and updated |
| [Leave request](apply_leave.php) and [leave status](leave_status.php) | Request and status screens |
| [Admin area](admin/) | Separate administrative pages |
| [Project overview (PDF)](TaskVibe.pdf) | Earlier design and project context |

## Try the Leave Desk showcase

The [Leave Desk](showcase/) is a runnable PHP upgrade of the existing leave workflow. It includes a demo employee request, a separate review queue, and scoped activity history. It uses PHP with PDO SQLite and fictional roles. Follow the local setup guide; this is not a hosted demo or a production login.

1. **Mika (employee):** submit a three-day annual leave request.
2. **Tari (employee):** verify Mika’s request and activity are not visible.
3. **Nora (reviewer):** open the pending queue and approve the request.
4. **Mika:** verify the approved status and one decision in the history. The workflow tests also cover exact decision retries and rollback if history cannot be saved.

Run `php showcase/tests/workflow.php` from the repository root to check the core workflow. The original application is preserved.

## Legacy app status

The notes below describe the original application, not the runnable Leave Desk showcase. The legacy app is a source walkthrough, not a production deployment guide. A repeatable database setup and automated test run have not been verified. Review authentication, database queries and configuration before any deployment; use only disposable local data for evaluation.

## Original project notes

Organizations with Seamless Workforce Management with Taskvibe

TaskVibe  is a comprehensive task management application tailored to meet the unique needs of organizations in managing their workforce efficiently. With powerful features designed for collaboration, productivity, and organization TaskVibe  simplifies workforce management, ensuring smooth operations and optimal productivity.

Features:
1. Team Collaboration
Facilitate seamless collaboration among team members with TaskVibe. Share tasks, projects, and updates in real-time, promoting teamwork and collective achievement.

2. Task Assignment and Tracking
Assign tasks to individual team members with ease and track their progress effortlessly. Keep everyone accountable and ensure tasks are completed on time.

3. Shift Scheduling
Streamline shift scheduling processes with TaskVibe intuitive scheduling tools. Easily create, manage, and distribute schedules, taking into account employee availability and preferences.

4. Performance Monitoring
Monitor employee performance and productivity effectively with insightful analytics and reporting tools. Identify top performers, track key metrics, and make data-driven decisions to optimize workforce efficiency.

5. Communication Channels
Foster open communication within your organization with built-in communication channels. Engage in discussions, share updates, and provide feedback, all within the TaskVibe platform.

6. Customizable Workflows
Adapt TaskVibe to fit your organization's unique workflows and requirements. Customize task categories, statuses, and workflows to align with your existing processes seamlessly.

Getting Started:
Admin Setup: Get started by setting up your organization's account and configuring user roles and permissions.
Add Employees: Add your workforce to the system and assign appropriate roles and permissions.
Create Tasks: Begin creating tasks and assigning them to respective team members.
Schedule Shifts: Set up shift schedules for your employees, considering their availability and preferences.
Monitor Performance: Utilize TaskVibe analytics tools to monitor employee performance and identify areas for improvement.
Encourage Collaboration: Foster collaboration among team members by encouraging communication and teamwork within the platform.
Installation:
TaskVibe  is accessible via web browsers and can be accessed from any device with an internet connection.
License: 

Taskvibe is licensed under the MIT License