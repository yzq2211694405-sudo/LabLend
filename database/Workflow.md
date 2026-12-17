## LabLend | Implementation plan

# Lab bookings and equipment loans

Show only available labs, time slots and devices. Submit lab and equipment requests separately.

## 01   Check availability when the page opens

**System**  Start with the rest of today. Check access, opening hours and bookings. Show only labs with free time and list their available slots.

**System**  List only registered devices with a free slot. Hide devices under repair, retired, deleted or overdue for return.

**Member**  Change the date or pick an available time to refresh the list. If nothing is available, the page suggests another date or time.

## 02   Book one lab

**Member**  Choose a lab and a time within a free slot, or pick a time first to see labs free for the entire period. Enter the purpose and submit.

**System**  Recheck the full period on submission. If the slot was taken, refresh the options and ask the member to choose again. Otherwise, save a pending request.

**Admin**  Approve or reject the booking. The system rechecks the slot before approval, saves the decision and shows it to the member.

## 03   Borrow one or more devices

**Member**  Choose pickup and return times. Select one or more devices available for the entire period. Enter a shared purpose and submit one request.

**System**  Recheck each device. If one is unavailable, keep the valid selections and ask the member to revise the list. Otherwise, save one pending loan with one line per device.

**Admin**  Approve or reject the whole loan. The system checks every device again before approval. A single conflict blocks the entire approval.

### Example  /  Tomorrow, 10:00 to 12:00

Lab A is booked from 11:00. Lab B is free throughout. Only Lab B appears. If the camera is available and the tripod is under repair, only the camera appears.

# Equipment returns and repairs

Students return faulty devices to an admin. Only admins can open repair tickets and sign off on repairs.

## 04   Check out and return equipment

**Admin**  Match each device to the approved loan. Check availability again before handover and record the pickup time for each device issued.

**Member**  If a device fails, stop using it, return it to the admin and explain the problem. Students cannot submit repair tickets.

**Admin**  Inspect each returned device and record its return time and condition. Process normal returns as usual. Keep suspected faulty devices out of circulation.

## 05   Inspect the device and open a ticket

**Admin**  After confirming the fault, select the asset tag, describe the issue and submit a repair ticket. Other devices on the same loan can be returned separately.

**System**  Record the reporting admin and time. Create an open ticket and set the device to maintenance. Block duplicate tickets, new requests, approvals and pickup for this device.

## 06   Test the repair and sign off

**Admin**  Set the ticket to in_progress when work starts. Test the repaired device in person. If it fails, send it back for repair. If it passes, enter notes and confirm acceptance.

**System**  Keep failed devices under maintenance. On acceptance, record the admin, time and notes. Mark the ticket resolved. Restore active only if no other fault remains and the device is neither retired nor deleted.

### Return, repair and acceptance are separate steps

A return ends the loan for that device. A repair ticket blocks lending. Only an admin’s sign-off can make the repaired device eligible for borrowing again.

## Availability and ownership

- **Admin** manages labs, categories and uniquely tagged devices. Keep history when disabling a lab or retiring a device. Equipment is independent of labs.
- **Frontend** requests fresh options on entry and after date or time changes. Hide unavailable options on request screens only. Members can view their own history and returns. Only admins see repair and acceptance controls. For multiple devices, show shared free times only.
- **Backend** returns eligible resources and slots for the current member. Check the full interval, allowing back-to-back requests. Lock affected resources and recheck in a transaction on submission and approval. Exclude the current request when approving.
- **Proposed policy** Only approved requests reserve time. Overlapping pending requests can coexist, but conflicting requests cannot both be approved. If pending requests hold time instead, define how cancellation, rejection and expiry release it.
- **QA** Check partial overlaps, adjacent slots, date changes, empty results, simultaneous submissions and a device becoming unavailable in a multi-device request.

## Team handoff

- **Frontend** shows each member their own requests, item-level returns and errors. Admin screens handle inventory, decisions, handovers and repairs.
- **Backend** checks permissions and availability on the server. Recheck under a transaction with locks on the affected resources before committing approvals, handovers and repair changes.
- **Database & ORM** provides models and relationships. Use users for members and admins, labs and lab_bookings for rooms, equipment_categories and equipment for assets, equipment_loans and equipment_loan_items for borrowing, and maintenance_records for faults.
- **QA** tests overlapping bookings, one unavailable item in a multi-device request, partial returns, duplicate fault reports, blocked checkout after approval, unauthorized closure and reopening availability after a verified repair.

## Example for the demo

A member books Lab A and separately requests a camera and tripod. The admin approves the lab and the loan in two decisions. The member returns the tripod first. The camera remains checked out. The camera fails. The member returns it and explains the problem. The admin records the return, inspects the camera and opens a ticket. The admin tests the repair before closing the ticket. The lab booking stays unchanged.


## Repair permissions and tests

- Only active lab_admin accounts may create, update or close repair tickets. Reject direct student requests with HTTP 403 and leave data unchanged.
- Set reported_by from the signed-in reporting admin and resolved_by from the accepting admin. The student's identity stays on the loan.
- For suspected damage, block lending in the return transaction to avoid a gap during inspection. If no fault is found, the admin can release the hold without a ticket.
- Failed inspection keeps in_progress and maintenance with no acceptance timestamp. A successful inspection does not override other loan conflicts.
- Proposed replacement for proposal test 11: a student returns a faulty device, an admin raises a ticket and an admin verifies the repair.
